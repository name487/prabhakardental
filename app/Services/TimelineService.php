<?php

namespace App\Services;

use App\Enums\PrescriptionStatus;
use App\Models\Patient;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Builds the chronological record of a patient. Clinical events are only included when asked for.
 */
class TimelineService
{
    /** @return Collection<int, array{at: CarbonInterface, type: string, title: string, detail: string, url: ?string}> */
    public function for(Patient $patient, bool $clinical): Collection
    {
        $events = collect();
        $add = function (?CarbonInterface $at, string $type, string $title, ?string $detail = null, ?string $url = null) use ($events): void {
            if ($at) {
                $events->push(['at' => $at, 'type' => $type, 'title' => $title, 'detail' => (string) $detail, 'url' => $url]);
            }
        };

        $add($patient->created_at, 'Registration', 'Patient registered', $patient->patient_code);
        foreach ($patient->medicalHistories()->with(['conditions', 'recorder'])->get() as $h) {
            $add($h->created_at, 'Medical history', 'Medical history recorded', collect([
                'Conditions: '.($h->conditionNames()->implode(', ') ?: 'none recorded'),
                'Allergies: '.($h->allergyNames()->implode(', ') ?: 'none recorded'),
                $h->current_medicines ? 'Medicines: '.$h->current_medicines : null,
                'By '.$h->recorder->name,
            ])->filter()->implode(' · '));
        }
        foreach ($patient->vitalSigns()->get() as $v) {
            $add($v->created_at, 'Vital signs', 'Vital signs recorded', $this->vitals($v->bloodPressure(), $v->pulse, $v->temperature, $v->oxygen_saturation, $v->weight));
        }
        foreach ($patient->appointments()->with('treatment')->get() as $a) {
            $add($a->created_at, 'Appointment', 'Appointment for '.$a->starts_at->format('d M Y, h:i A'), collect([$a->status->label(), $a->treatment?->name, $a->cancel_reason])->filter()->implode(' · '));
        }
        foreach ($patient->followUps()->get() as $f) {
            $add($f->created_at, 'Follow-up', 'Follow-up due '.$f->due_date->format('d M Y'), $f->status->label().($f->reason ? ' · '.$f->reason : ''));
        }
        foreach ($patient->invoices()->get() as $i) {
            $add($i->created_at, 'Bill', 'Invoice '.$i->invoice_number, Money::format($i->total).' · '.$i->status->label(), route('invoices.show', $i));
        }
        foreach ($patient->payments()->get() as $p) {
            $add($p->paid_at, 'Payment', 'Payment '.$p->receipt_number, Money::format($p->amount).' by '.$p->method->label().($p->voided_at ? ' · VOID: '.$p->void_reason : ''), route('invoices.show', $p->invoice_id));
        }
        foreach ($patient->consents()->get() as $c) {
            $add($c->created_at, 'Consent', ($c->granted ? 'Consent given: ' : 'Consent withdrawn: ').$c->purpose->label(), 'By '.$c->given_by.' ('.$c->relationship.')');
        }

        if ($clinical) {
            foreach ($patient->consultations()->with(['diagnoses', 'addenda.recorder'])->get() as $c) {
                $add($c->created_at, 'Consultation', 'Consultation '.mb_strtolower($c->status->label()), $c->complaint, route('consultations.show', $c));
                foreach ($c->diagnoses as $d) {
                    $add($d->created_at, 'Diagnosis', $d->name, $d->tooth_number ? 'Tooth '.$d->tooth_number : '', route('consultations.show', $c));
                }
                foreach ($c->addenda as $note) {
                    $add($note->created_at, 'Consultation', 'Addendum by '.$note->recorder->name, $note->body, route('consultations.show', $c));
                }
            }
            foreach ($patient->toothRecords()->with('condition')->get() as $t) {
                $add($t->created_at, 'Dental chart', "Tooth {$t->tooth_number}: {$t->condition->name}", collect([$t->surfaces ? 'Surfaces '.implode(', ', $t->surfaces) : null, $t->notes])->filter()->implode(' · '));
            }
            foreach ($patient->treatments()->with(['teeth', 'sessions'])->get() as $t) {
                $where = $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '';
                $add($t->created_at, 'Treatment', 'Treatment added: '.$t->name.$where, 'Now '.mb_strtolower($t->status->label()));
                foreach ($t->sessions as $s) {
                    $add($s->created_at, 'Treatment', "{$t->name}{$where}: session {$s->session_number}", $s->notes);
                }
                $add($t->completed_at, 'Treatment', 'Treatment completed: '.$t->name.$where);
            }
            foreach ($patient->prescriptions()->with('items')->where('status', '!=', PrescriptionStatus::Draft)->get() as $p) {
                $add($p->approved_at, 'Prescription', 'Prescription '.$p->prescription_number.($p->status === PrescriptionStatus::Superseded ? ' (superseded)' : ''), $p->items->pluck('name')->implode(', '), route('prescriptions.pdf', $p));
            }
        }

        return $events->sortByDesc(fn (array $event) => $event['at']->getTimestamp())->values();
    }

    public function vitals(?string $bp, mixed $pulse, mixed $temperature, mixed $spo2, mixed $weight): string
    {
        return collect([
            $bp ? "BP {$bp} mmHg" : null, $pulse ? "Pulse {$pulse}/min" : null, $temperature ? "Temp {$temperature} °F" : null,
            $spo2 ? "SpO₂ {$spo2}%" : null, $weight ? "Weight {$weight} kg" : null,
        ])->filter()->implode(' · ');
    }
}
