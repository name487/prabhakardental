<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Http\Requests\VitalSignRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\LookupOption;
use App\Models\Patient;
use App\Models\Visit;
use App\Services\PatientService;
use App\Services\VisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function __construct(private VisitService $visits) {}

    /** Step 1 of the guided visit: find or register the patient, then record vital signs. */
    public function create(Request $request): View
    {
        $patient = Patient::query()->with(['latestHistory.conditions', 'latestVitals'])->whereNull('archived_at')->find($request->integer('patient'));
        if ($patient) {
            AuditLog::record('viewed', 'Patient chosen for a visit', $patient, $patient->id);
        }

        return view('visits.create', [
            ...($patient ? $this->panel($patient) : ['patient' => null]),
            'recent' => Patient::query()->search($request->string('q'))->whereNull('archived_at')->latest('id')->limit(20)->get(),
        ]);
    }

    /** The file summary shown beside the patient list before the visit is started. */
    public function summary(Patient $patient): View
    {
        AuditLog::record('viewed', 'Patient summary', $patient, $patient->id);

        return view('visits.preview', $this->panel($patient->load(['latestHistory.conditions', 'latestVitals'])));
    }

    /** @return array<string, mixed> */
    private function panel(Patient $patient): array
    {
        return [
            'patient' => $patient, 'visit' => $this->visits->activeToday($patient), 'booking' => $this->visits->bookedToday($patient),
            'returning' => $patient->visits()->where('status', VisitStatus::Completed)->exists(),
            'complaints' => LookupOption::query()->active()->where('group', 'complaint')->orderBy('sort_order')->pluck('value'),
        ];
    }

    public function begin(Request $request, Patient $patient, PatientService $patients): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::enum(VisitType::class)], 'complaint' => ['nullable', 'string', 'max:250'], ...VitalSignRequest::vitalRules(),
        ]);
        $visit = DB::transaction(function () use ($data, $patient, $patients, $request): Visit {
            $visit = $this->visits->activeToday($patient)
                ?? $this->visits->checkIn($patient, $request->user(), VisitType::from($data['type'] ?? 'new'), $data['complaint'] ?? null);
            $patients->recordVitals($patient, $data, $request->user(), $visit);

            return $visit;
        });

        return redirect()->route('invoices.create', [$patient, 'visit' => $visit->id])->with('status', "{$patient->name} is in today's queue with token {$visit->token_number}.");
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(VisitType::class)],
            'complaint' => ['nullable', 'string', 'max:250'],
        ]);
        $visit = $this->visits->checkIn($patient, $request->user(), VisitType::from($data['type']), $data['complaint'] ?? null);

        return back()->with('status', "{$patient->name} checked in. Token {$visit->token_number}.");
    }

    public function checkInAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        $visit = $this->visits->checkIn($appointment->patient, $request->user(), $appointment->type, $appointment->complaint, $appointment);

        return back()->with('status', "{$appointment->patient->name} checked in. Token {$visit->token_number}.");
    }

    public function start(Visit $visit): RedirectResponse
    {
        return redirect()->route('consultations.show', $this->visits->startConsultation($visit));
    }

    public function cancel(Visit $visit): RedirectResponse
    {
        $this->visits->cancel($visit);

        return back()->with('status', 'Removed from the queue.');
    }
}
