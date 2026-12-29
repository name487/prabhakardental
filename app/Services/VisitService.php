<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ConsultationStatus;
use App\Enums\FollowUpStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VisitService
{
    public function __construct(private SequenceService $sequences) {}

    /** The patient's visit that is still waiting or with the doctor today. */
    public function activeToday(Patient $patient): ?Visit
    {
        return $patient->visits()->whereDate('visit_date', today())->whereIn('status', [VisitStatus::Waiting, VisitStatus::InConsultation])->latest('id')->first();
    }

    public function bookedToday(Patient $patient): ?Appointment
    {
        return $patient->appointments()->whereDate('starts_at', today())->where('status', AppointmentStatus::Booked)->orderBy('starts_at')->first();
    }

    public function checkIn(Patient $patient, User $user, VisitType $type, ?string $complaint, ?Appointment $appointment = null): Visit
    {
        return DB::transaction(function () use ($patient, $user, $type, $complaint, $appointment): Visit {
            Patient::query()->lockForUpdate()->findOrFail($patient->id);
            $doctor = User::clinicDoctor();
            if (! $doctor) {
                throw ValidationException::withMessages(['patient' => 'No active doctor account exists. Ask the administrator to add one.']);
            }
            if ($patient->archived_at) {
                throw ValidationException::withMessages(['patient' => 'This profile is archived. Restore it before checking in.']);
            }
            if ($this->activeToday($patient)) {
                throw ValidationException::withMessages(['patient' => $patient->name.' is already in today\'s queue.']);
            }

            // A walk-in who turns out to be booked today uses that booking.
            $appointment ??= $this->bookedToday($patient);
            if ($appointment) {
                $appointment->refresh();
                if ($appointment->status !== AppointmentStatus::Booked || ! $appointment->starts_at->isToday()) {
                    throw ValidationException::withMessages(['patient' => 'Only today\'s booked appointments can be checked in.']);
                }
            }

            $visit = Visit::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'appointment_id' => $appointment?->id,
                'visit_date' => today(),
                'token_number' => $this->sequences->next('token:'.today()->toDateString()),
                'type' => $type,
                'complaint' => $complaint ?: $appointment?->complaint,
                'status' => VisitStatus::Waiting,
                'checked_in_at' => now(),
                'created_by' => $user->id,
            ]);
            $appointment?->update(['status' => AppointmentStatus::CheckedIn]);
            $appointment?->followUp?->update(['status' => FollowUpStatus::Completed, 'completed_at' => now()]);

            return $visit;
        });
    }

    public function startConsultation(Visit $visit): Consultation
    {
        return DB::transaction(function () use ($visit): Consultation {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);
            if ($visit->consultation) {
                return $visit->consultation;
            }
            if ($visit->status !== VisitStatus::Waiting) {
                throw ValidationException::withMessages(['visit' => 'This visit is '.mb_strtolower($visit->status->label()).'.']);
            }

            $visit->update(['status' => VisitStatus::InConsultation, 'started_at' => now()]);

            return Consultation::create([
                'visit_id' => $visit->id,
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'complaint' => $visit->complaint,
                'status' => ConsultationStatus::Draft,
            ]);
        });
    }

    public function cancel(Visit $visit): void
    {
        DB::transaction(function () use ($visit): void {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);
            if ($visit->status !== VisitStatus::Waiting) {
                throw ValidationException::withMessages(['visit' => 'Only waiting patients can be removed from the queue.']);
            }
            $visit->update(['status' => VisitStatus::Cancelled]);
            $visit->appointment?->update(['status' => AppointmentStatus::Cancelled, 'cancel_reason' => 'Patient left before consultation']);
        });
    }
}
