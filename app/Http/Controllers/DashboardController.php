<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\FollowUpStatus;
use App\Enums\TreatmentStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\FollowUp;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();

        return redirect()->route(match (true) {
            $user->can('doctor.dashboard') => 'doctor.dashboard',
            $user->can('reception.dashboard') => 'reception.dashboard',
            default => 'reports.index',
        });
    }

    public function reception(Request $request): View
    {
        $visits = Visit::query()->with(['patient', 'vitals', 'invoices', 'consultation.followUp'])->whereDate('visit_date', today())->orderBy('token_number')->get();
        $present = $visits->where('status', '!=', VisitStatus::Cancelled);

        return view($request->hasHeader('X-Background') ? 'dashboard.reception-live' : 'dashboard.reception', [
            'visits' => $visits,
            // Patients seen today who still have treatment the doctor recorded but nobody has billed.
            'toBill' => PatientTreatment::query()->unbilled()->whereIn('patient_id', $visits->pluck('patient_id'))
                ->whereIn('status', [TreatmentStatus::InProgress, TreatmentStatus::Completed])->pluck('patient_id')->unique(),
            'appointments' => Appointment::query()->with(['patient', 'treatment'])->where('status', AppointmentStatus::Booked)
                ->whereDate('starts_at', '>=', today())->whereDate('starts_at', '<=', today()->addDays(7))->orderBy('starts_at')->limit(30)->get(),
            'stats' => [
                ["Today's patients", $present->count(), 'teal'],
                ['New patients', $present->where('type', VisitType::New)->count(), 'blue'],
                ['Follow-up patients', $present->where('type', VisitType::FollowUp)->count(), 'violet'],
                ['Waiting', $visits->where('status', VisitStatus::Waiting)->count(), 'amber'],
                ['Completed', $visits->where('status', VisitStatus::Completed)->count(), 'green'],
                ['Upcoming', Appointment::query()->where('status', AppointmentStatus::Booked)->where('starts_at', '>=', now())->count(), 'gray'],
            ],
        ]);
    }

    public function doctor(Request $request): View
    {
        $visits = Visit::query()->with(['patient.latestHistory.conditions', 'vitals', 'invoices', 'consultation.followUp.appointment'])->whereDate('visit_date', today())->orderBy('token_number')->get();
        $appointments = Appointment::query()->with(['patient', 'treatment', 'visit.consultation'])->whereDate('starts_at', today())->orderBy('starts_at')->get();
        $sessions = PatientTreatment::query()->with(['patient', 'teeth'])->whereIn('status', [TreatmentStatus::Planned, TreatmentStatus::InProgress]);
        $overdue = FollowUp::query()->with('patient')->whereIn('status', FollowUpStatus::open())->whereDate('due_date', '<', today())->orderBy('due_date');
        $present = $visits->where('status', '!=', VisitStatus::Cancelled);
        $scheduled = $this->scheduledTreatments($appointments, (clone $sessions)->whereDate('next_session_date', today())->get());

        return view($request->hasHeader('X-Background') ? 'dashboard.doctor-live' : 'dashboard.doctor', [
            'visits' => $visits,
            'appointments' => $appointments,
            'scheduled' => $scheduled,
            'upcoming' => Appointment::query()->with(['patient', 'treatment'])->where('status', AppointmentStatus::Booked)
                ->whereDate('starts_at', '>', today())->whereDate('starts_at', '<=', today()->addDays(7))->orderBy('starts_at')->get(),
            'pendingSessions' => (clone $sessions)->orderByRaw('next_session_date is null')->orderBy('next_session_date')->limit(8)->get(),
            'pendingCount' => $sessions->count(),
            'overdue' => (clone $overdue)->limit(8)->get(),
            'overdueCount' => $overdue->count(),
            'stats' => [
                ['Appointments today', $appointments->where('status', '!=', AppointmentStatus::Cancelled)->count(), 'teal'],
                ['New patients', $present->where('type', VisitType::New)->count(), 'blue'],
                ['Follow-up patients', $present->where('type', VisitType::FollowUp)->count(), 'violet'],
                ['Waiting', $visits->where('status', VisitStatus::Waiting)->count(), 'amber'],
                ['Treatments today', $scheduled->count(), 'teal'],
                ['Pending sessions', $sessions->count(), 'gray'],
                ['Overdue follow-ups', $overdue->count(), 'red'],
            ],
        ]);
    }

    /**
     * Treatments booked for today, plus sessions due today that have no appointment for the same treatment.
     *
     * @param  Collection<int, Appointment>  $appointments
     * @param  Collection<int, PatientTreatment>  $dueSessions
     * @return Collection<int, array{patient: Patient, name: string, time: ?Carbon}>
     */
    private function scheduledTreatments(Collection $appointments, Collection $dueSessions): Collection
    {
        $booked = $appointments->whereNotNull('treatment_id')->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow]);
        $unbooked = $dueSessions->reject(fn (PatientTreatment $due) => $booked->contains(
            fn (Appointment $appointment) => $appointment->patient_id === $due->patient_id && $appointment->treatment_id === $due->treatment_id));

        return $booked->map(fn (Appointment $a) => ['patient' => $a->patient, 'name' => $a->treatment->name, 'time' => $a->starts_at])->values()->toBase()
            ->concat($unbooked->map(fn (PatientTreatment $t) => ['patient' => $t->patient, 'name' => $t->name.($t->teethLabel() ? ' · tooth '.$t->teethLabel() : ''), 'time' => null]));
    }
}
