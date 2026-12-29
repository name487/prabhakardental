<?php

namespace App\Http\Controllers;

use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisitController extends Controller
{
    public function __construct(private VisitService $visits) {}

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
