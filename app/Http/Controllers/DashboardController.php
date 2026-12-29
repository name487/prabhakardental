<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\FollowUpStatus;
use App\Enums\TreatmentStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\FollowUp;
use App\Models\PatientTreatment;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ['Upcoming appointments', Appointment::query()->where('status', AppointmentStatus::Booked)->where('starts_at', '>=', now())->count(), 'gray'],
            ],
        ]);
    }

    public function doctor(Request $request): View
    {
        $visits = Visit::query()->with(['patient.latestHistory.conditions', 'vitals', 'invoices', 'consultation.followUp.appointment'])->whereDate('visit_date', today())->orderBy('token_number')->get();
        $appointments = Appointment::query()->with(['patient', 'treatment', 'visit.consultation'])->whereDate('starts_at', today())->orderBy('starts_at')->get();
        $sessions = PatientTreatment::query()->with(['patient', 'teeth'])->whereIn('status', [TreatmentStatus::Planned, TreatmentStatus::InProgress]);
        $overdue = FollowUp::query()->with('patient')->whereIn('status', FollowUpStatus::open())->whereDate('due_date', '<', today())->orderBy('due_date');
        $scheduled = $appointments->whereNotNull('treatment_id')->where('status', '!=', AppointmentStatus::Cancelled);

        return view($request->hasHeader('X-Background') ? 'dashboard.doctor-live' : 'dashboard.doctor', [
            'visits' => $visits,
            'appointments' => $appointments,
            'upcoming' => Appointment::query()->with(['patient', 'treatment'])->where('status', AppointmentStatus::Booked)
                ->whereDate('starts_at', '>', today())->whereDate('starts_at', '<=', today()->addDays(7))->orderBy('starts_at')->get(),
            'pendingSessions' => (clone $sessions)->orderByRaw('next_session_date is null')->orderBy('next_session_date')->limit(8)->get(),
            'overdue' => (clone $overdue)->limit(8)->get(),
            'stats' => [
                ["Today's appointments", $appointments->where('status', '!=', AppointmentStatus::Cancelled)->count(), 'teal'],
                ['New patients', $visits->where('status', '!=', VisitStatus::Cancelled)->where('type', VisitType::New)->count(), 'blue'],
                ['Follow-up patients', $visits->where('status', '!=', VisitStatus::Cancelled)->where('type', VisitType::FollowUp)->count(), 'violet'],
                ['Waiting', $visits->where('status', VisitStatus::Waiting)->count(), 'amber'],
                ['Scheduled treatments', $scheduled->count(), 'green'],
                ['Pending sessions', $sessions->count(), 'gray'],
                ['Overdue follow-ups', $overdue->count(), 'red'],
            ],
        ]);
    }
}
