<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\FollowUpStatus;
use App\Models\Appointment;
use App\Models\FollowUp;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    /** @param array<string, mixed> $data */
    public function book(array $data, User $user): Appointment
    {
        return DB::transaction(function () use ($data, $user): Appointment {
            $doctor = $this->lockDoctor();
            [$start, $end] = $this->slot($data);
            $this->ensureFree($doctor, $start, $end);

            $followUp = empty($data['follow_up_id']) ? null
                : FollowUp::query()->where('patient_id', $data['patient_id'])->whereIn('status', FollowUpStatus::open())->find($data['follow_up_id']);

            $appointment = Appointment::create([
                'patient_id' => $data['patient_id'],
                'doctor_id' => $doctor->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'type' => $data['type'],
                'treatment_id' => $data['treatment_id'] ?? null,
                'patient_treatment_id' => $data['patient_treatment_id'] ?? $followUp?->patient_treatment_id,
                'complaint' => $data['complaint'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => AppointmentStatus::Booked,
                'created_by' => $user->id,
            ]);
            $followUp?->update(['status' => FollowUpStatus::Booked, 'appointment_id' => $appointment->id]);

            return $appointment;
        });
    }

    /** @param array<string, mixed> $data */
    public function reschedule(Appointment $appointment, array $data): void
    {
        DB::transaction(function () use ($appointment, $data): void {
            $doctor = $this->lockDoctor();
            $this->ensureBooked($appointment->refresh());
            [$start, $end] = $this->slot($data);
            $this->ensureFree($doctor, $start, $end, $appointment->id);

            $appointment->update([
                'doctor_id' => $doctor->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'type' => $data['type'],
                'treatment_id' => $data['treatment_id'] ?? null,
                'complaint' => $data['complaint'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function close(Appointment $appointment, AppointmentStatus $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($appointment, $status, $reason): void {
            $this->ensureBooked(Appointment::query()->lockForUpdate()->findOrFail($appointment->id));
            $appointment->update(['status' => $status, 'cancel_reason' => $reason]);
            $appointment->followUp?->update(['status' => FollowUpStatus::Pending, 'appointment_id' => null]);
        });
    }

    /**
     * Slot start times for a day, each with whether it is still free.
     *
     * @return list<array{time: string, free: bool}>
     */
    public function slots(Carbon $date, ?int $exceptId = null): array
    {
        if (! $this->isWorkingDay($date)) {
            return [];
        }

        $busy = Appointment::query()->whereDate('starts_at', $date)
            ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow])
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->get(['starts_at', 'ends_at']);
        $slots = [];
        $step = max(5, Setting::int('slot_minutes'));
        $cursor = $date->copy()->setTimeFromTimeString((string) Setting::get('opening_time'));
        $close = $date->copy()->setTimeFromTimeString((string) Setting::get('closing_time'));

        while ($cursor < $close) {
            $end = $cursor->copy()->addMinutes($step);
            $slots[] = [
                'time' => $cursor->format('H:i'),
                'free' => $cursor->isFuture() && ! $busy->contains(fn (Appointment $a) => $a->starts_at < $end && $a->ends_at > $cursor),
            ];
            $cursor = $end;
        }

        return $slots;
    }

    public function isWorkingDay(Carbon $date): bool
    {
        return in_array((string) $date->dayOfWeekIso, explode(',', (string) Setting::get('working_days')), true);
    }

    private function lockDoctor(): User
    {
        $doctor = User::clinicDoctor();
        if (! $doctor) {
            throw ValidationException::withMessages(['date' => 'No active doctor account exists. Ask the administrator to add one.']);
        }

        // Serialises bookings so two receptionists cannot take the same slot at once.
        return User::query()->lockForUpdate()->findOrFail($doctor->id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{Carbon, Carbon}
     */
    private function slot(array $data): array
    {
        $start = Carbon::parse($data['date'].' '.$data['time']);
        $end = $start->copy()->addMinutes((int) $data['duration']);

        if ($start->isPast()) {
            throw ValidationException::withMessages(['time' => 'Choose a time in the future.']);
        }
        if (! $this->isWorkingDay($start)) {
            throw ValidationException::withMessages(['date' => 'The clinic is closed on '.$start->format('l').'s.']);
        }
        if ($start->format('H:i') < Setting::get('opening_time') || ! $end->isSameDay($start) || $end->format('H:i') > Setting::get('closing_time')) {
            throw ValidationException::withMessages(['time' => 'This is outside clinic hours ('.Setting::get('opening_time').' to '.Setting::get('closing_time').').']);
        }

        return [$start, $end];
    }

    private function ensureFree(User $doctor, Carbon $start, Carbon $end, ?int $exceptId = null): void
    {
        $clash = Appointment::query()->with('patient')->where('doctor_id', $doctor->id)
            ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow])
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->first();

        if ($clash) {
            throw ValidationException::withMessages([
                'time' => "This time is taken: {$clash->patient->name}, {$clash->starts_at->format('h:i A')} to {$clash->ends_at->format('h:i A')}.",
            ]);
        }
    }

    private function ensureBooked(Appointment $appointment): void
    {
        if ($appointment->status !== AppointmentStatus::Booked) {
            throw ValidationException::withMessages(['time' => 'This appointment is already '.mb_strtolower($appointment->status->label()).'.']);
        }
    }
}
