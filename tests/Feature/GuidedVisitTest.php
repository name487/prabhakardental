<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Tests\ClinicTestCase;

class GuidedVisitTest extends ClinicTestCase
{
    public function test_doctor_working_alone_completes_all_six_steps(): void
    {
        $this->actingAs($this->doctor);
        $this->get('/visits/new')->assertOk()->assertSee('Is this an existing patient?');
        $this->get('/patients/create?visit=1')->assertOk()->assertSee('Register and continue');

        $this->post('/patients', $this->patientForm([
            'visit_type' => 'new', 'complaint' => 'Tooth pain', 'systolic' => 124, 'diastolic' => 82, 'blood_sugar' => 110, 'height' => 165.5,
            'other_allergies' => 'Latex', 'allergy_notes' => 'Rash in 2019', 'sensitivities' => 'Cold, Sweet',
        ]))->assertSessionHasNoErrors();
        $patient = Patient::query()->sole();
        $visit = Visit::query()->sole();
        $billing = "/patients/{$patient->id}/invoices/create?visit={$visit->id}";
        $this->assertSame($visit->id, $patient->latestVitals->visit_id);
        $this->assertStringContainsString('Sugar 110 mg/dL', $patient->latestVitals->summary());
        $this->get($billing)->assertOk()->assertSee('Rash in 2019')->assertSee('Sensitive: Cold')->assertSee('Sensitive: Sweet')->assertSee('Skip to consultation');

        $filling = $this->treatment('Dental Filling', '800');
        $this->post("/patients/{$patient->id}/invoices", [
            'visit_id' => $visit->id, 'guided' => 1, 'consultation_charge' => 300, 'amount_paid' => 1900, 'method' => 'cash',
            'catalogue' => [['treatment_id' => $filling->id, 'quantity' => 2, 'amount' => 800]],
        ])->assertSessionHasNoErrors()->assertRedirect($billing);
        $this->assertSame('1900.00', Invoice::query()->sole()->total);
        $this->get($billing)->assertSee('Bill ready for this visit')->assertSee('Continue to consultation');

        $this->post("/visits/{$visit->id}/start")->assertRedirect();
        $consultation = $visit->refresh()->consultation;
        $base = "/consultations/{$consultation->id}";
        $this->putJson("{$base}/details", ['complaint' => 'Tooth pain', 'treatment_plan' => 'Review in a week', 'follow_up_date' => '2026-06-09', 'follow_up_reason' => 'Review'])->assertOk();
        $this->postJson("{$base}/treatments", ['treatment_ids' => [$filling->id], 'teeth' => [16, 26], 'status' => 'completed'])->assertOk();
        $this->putJson("{$base}/prescription", ['clinical_advice' => 'Soft diet'])->assertOk();
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertUnprocessable()->assertJsonValidationErrors('diagnosis');
        $this->diagnose($consultation);
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertOk();

        $prescription = Prescription::query()->sole();
        $this->assertSame('Latex', $prescription->allergy_text);
        $this->assertStringContainsString('Dental Filling (tooth 16): completed', $prescription->treatment_text);
        $this->get("/prescriptions/{$prescription->id}/pdf")->assertOk();

        $followUp = $consultation->refresh()->followUp;
        $this->get($base)->assertOk()->assertSee('Book the next visit now?')->assertSee('Review in a week');
        $this->post('/appointments', [
            'patient_id' => $patient->id, 'consultation' => $consultation->id, 'follow_up_id' => $followUp->id,
            'date' => '2026-06-09', 'time' => '11:00', 'duration' => 30, 'type' => 'follow_up',
        ])->assertSessionHasNoErrors()->assertRedirect($base.'#followup');
        $this->assertSame(Appointment::query()->sole()->id, $followUp->refresh()->appointment_id);
        $this->get($base)->assertSee('Next visit booked')->assertSee('Visit complete for')->assertSee('Open bill PDF');
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('Dental Filling');
    }

    public function test_treatment_billed_in_advance_is_not_billed_again(): void
    {
        $consultation = $this->consultation();
        $patient = $consultation->patient;
        $filling = $this->treatment('Dental Filling', '800');
        $this->actingAs($this->reception)->post("/patients/{$patient->id}/invoices", [
            'visit_id' => $consultation->visit_id, 'catalogue' => [['treatment_id' => $filling->id, 'quantity' => 1, 'amount' => 700]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->doctor);
        $base = "/consultations/{$consultation->id}/treatments";
        $this->postJson($base, ['treatment_ids' => [$filling->id], 'teeth' => [36], 'status' => 'recommended'])->assertOk();
        $recommended = $patient->treatments()->sole();
        $this->assertFalse($recommended->isBilled(), 'A recommendation must not use up the paid line.');

        $this->postJson($base, ['treatment_ids' => [$filling->id], 'teeth' => [16, 26], 'status' => 'completed'])->assertOk();
        $this->assertSame(['700.00', '800.00'], $patient->treatments()->where('status', 'completed')->orderBy('id')->pluck('charges')->all());
        $this->assertSame(1, $patient->treatments()->unbilled()->where('status', 'completed')->count());

        $this->patchJson("{$base}/{$recommended->id}", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(1, Invoice::query()->sole()->items()->whereNotNull('patient_treatment_id')->count());
    }

    public function test_returning_patient_joins_the_queue_once(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception);
        $this->get("/visits/new?patient={$patient->id}")->assertOk()->assertSee($patient->name);
        $this->post("/patients/{$patient->id}/visits/begin", ['type' => 'follow_up', 'pulse' => 70])->assertSessionHasNoErrors();
        $this->post("/patients/{$patient->id}/visits/begin", [])->assertSessionHasNoErrors();
        $this->assertSame(1, $patient->visits()->count());
        $this->assertSame(1, $patient->vitalSigns()->count());

        $visit = $patient->visits()->sole();
        $this->get("/patients/{$patient->id}/invoices/create?visit={$visit->id}")->assertOk()->assertSee('send to doctor')->assertDontSee('Skip to consultation');
        $other = Patient::factory()->create();
        $this->get("/patients/{$other->id}/invoices/create?visit={$visit->id}")->assertNotFound();
    }

    public function test_registration_is_not_half_saved_when_the_visit_cannot_start(): void
    {
        User::query()->whereKey($this->doctor->id)->update(['is_active' => false]);
        $this->actingAs($this->reception)->post('/patients', $this->patientForm(['visit_type' => 'new']))->assertSessionHasErrors('patient');
        $this->assertSame(0, Patient::query()->count());
    }

    public function test_administrator_cannot_use_the_visit_screens(): void
    {
        $this->actingAs($this->admin)->get('/visits/new')->assertForbidden();
    }

    public function test_calendar_views_and_filters_render(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception);
        $this->post('/appointments', ['patient_id' => $patient->id, 'date' => '2026-06-03', 'time' => '12:00', 'duration' => 30, 'type' => 'new'])->assertSessionHasNoErrors();
        foreach (['week', 'month'] as $view) {
            $this->get("/appointments?view={$view}&date=2026-06-03")->assertOk()->assertSee($patient->name)->assertSee('Busiest day');
            $this->get("/appointments?view={$view}&date=2026-06-03&show=follow_up")->assertOk()->assertDontSee($patient->name);
        }
    }

    public function test_paying_first_leads_the_doctor_straight_into_the_consultation(): void
    {
        $visit = Visit::query()->findOrFail($this->startVisit(Patient::factory()->create()));
        $bill = ['visit_id' => $visit->id, 'guided' => 1, 'start' => 1, 'consultation_charge' => 300, 'amount_paid' => 300, 'method' => 'cash'];
        $url = "/patients/{$visit->patient_id}/invoices";
        $this->actingAs($this->reception)->post($url, $bill)->assertRedirect("{$url}/create?visit={$visit->id}");
        $this->assertNull($visit->refresh()->consultation, 'Only the doctor starts a consultation.');

        $second = Visit::query()->findOrFail($this->startVisit(Patient::factory()->create()));
        $this->actingAs($this->doctor)->post("/patients/{$second->patient_id}/invoices", [...$bill, 'visit_id' => $second->id])
            ->assertSessionHasNoErrors()->assertRedirect("/consultations/{$second->refresh()->consultation->id}");
        $this->assertSame('300.00', $second->invoices()->sole()->amount_paid);
    }

    public function test_patient_file_books_an_appointment_and_stays_open(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception)->get("/patients/{$patient->id}")->assertOk()->assertSee('Visit & treatment history', false)->assertDontSee('Danger zone');
        $this->post('/appointments', ['patient_id' => $patient->id, 'back' => 'patient', 'date' => '2026-06-09', 'time' => '11:00', 'duration' => 30, 'type' => 'new'])
            ->assertSessionHasNoErrors()->assertRedirect("/patients/{$patient->id}");
        $this->assertSame(1, $patient->appointments()->count());
        $this->actingAs($this->admin)->get("/patients/{$patient->id}")->assertOk()->assertSee('Danger zone')->assertSee('cannot be deleted')->assertDontSee('Book appointment');
    }

    private function startVisit(Patient $patient): int
    {
        $this->actingAs($this->reception)->post("/patients/{$patient->id}/visits/begin", ['type' => 'new'])->assertSessionHasNoErrors();

        return $patient->visits()->sole()->id;
    }
}
