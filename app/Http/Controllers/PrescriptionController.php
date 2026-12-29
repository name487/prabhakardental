<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PrescriptionStatus;
use App\Models\AuditLog;
use App\Models\Prescription;
use App\Services\PrescriptionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrescriptionController extends Controller
{
    public function __construct(private PrescriptionService $prescriptions) {}

    public function pdf(Request $request, Prescription $prescription): Response
    {
        abort_if($prescription->status === PrescriptionStatus::Draft, 404, 'The prescription is not approved yet.');
        AuditLog::record('printed', 'Prescription '.$prescription->prescription_number.' printed or downloaded', $prescription, $prescription->patient_id);
        $prescription->load(['items', 'patient', 'doctor', 'consultation.visit.invoices', 'consultation.followUp.appointment.treatment']);
        $next = $prescription->consultation->followUp?->appointment;
        $pdf = Pdf::loadView('pdf.prescription', [
            'prescription' => $prescription,
            'booked' => $next?->status === AppointmentStatus::Booked ? $next : null,
            'bills' => $prescription->consultation->visit->invoices->where('status', '!=', InvoiceStatus::Cancelled)->pluck('invoice_number')->implode(', '),
        ]);
        $name = str_replace('/', '-', $prescription->prescription_number).'.pdf';

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    public function revise(Request $request, Prescription $prescription): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        $this->prescriptions->revise($prescription, $data['reason']);

        return redirect()->to(route('consultations.show', $prescription->consultation_id).'#prescription')->with('status', 'Revision started. The original stays valid until you approve this one.');
    }

    public function approve(Request $request, Prescription $prescription): RedirectResponse
    {
        $request->validate(['reviewed' => ['accepted']]);
        abort_if($prescription->consultation->isDraft(), 409, 'Complete the consultation to approve its prescription.');
        $this->prescriptions->approve($prescription, $request->user());

        return redirect()->to(route('consultations.show', $prescription->consultation_id).'#prescription')->with('status', 'Revised prescription approved.');
    }

    public function discard(Prescription $prescription): RedirectResponse
    {
        $this->prescriptions->discardRevision($prescription);

        return redirect()->to(route('consultations.show', $prescription->consultation_id).'#prescription')->with('status', 'Revision discarded.');
    }
}
