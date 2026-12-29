<?php

namespace Tests\Feature;

use App\Enums\FollowUpStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\TreatmentStatus;
use App\Enums\VisitStatus;
use App\Models\Diagnosis;
use App\Models\FollowUp;
use App\Models\MedicalCondition;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\ToothCondition;
use Tests\ClinicTestCase;

class ConsultationTest extends ClinicTestCase
{
    private function medicine(string $name): Medicine
    {
        return Medicine::query()->where('name', $name)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function item(Medicine $medicine): array
    {
        return ['medicine_id' => $medicine->id, 'dosage' => $medicine->dosage, 'frequency' => $medicine->frequency, 'duration' => $medicine->duration, 'food_timing' => 'after'];
    }

    public function test_full_consultation(): void
    {
        $consultation = $this->consultation();
        $base = "/consultations/{$consultation->id}";
        $this->actingAs($this->doctor)->get($base)->assertOk()->assertSee('Dental chart');

        $caries = $this->diagnosis('Dental Caries');
        $this->postJson("{$base}/diagnoses", ['diagnosis_ids' => [$caries->id, $this->diagnosis('Gingivitis')->id], 'teeth' => [16, 17]])->assertOk()->assertJsonCount(4, 'state.diagnoses');
        $this->postJson("{$base}/diagnoses", ['diagnosis_ids' => [$caries->id], 'teeth' => [16]])->assertJsonCount(4, 'state.diagnoses');
        $gingivitis = $consultation->diagnoses()->where('name', 'Gingivitis')->get();
        foreach ($gingivitis as $row) {
            $this->deleteJson("{$base}/diagnoses/{$row->id}")->assertOk();
        }

        $this->postJson("{$base}/teeth", ['teeth' => [16], 'tooth_condition_id' => ToothCondition::query()->where('name', 'Caries')->value('id'), 'surfaces' => ['O']])->assertJsonPath('state.teeth.16.symbol', 'C');
        $this->postJson("{$base}/teeth", ['teeth' => [16], 'tooth_condition_id' => ToothCondition::query()->where('name', 'Filled')->value('id')])->assertJsonPath('state.teeth.16.symbol', 'F')->assertJsonCount(2, 'state.teeth.16.history');
        $this->postJson("{$base}/teeth", ['teeth' => [19], 'tooth_condition_id' => 1])->assertUnprocessable();

        $rct = $this->treatment('Root Canal Treatment (RCT)', '4500');
        $scaling = $this->treatment('Scaling and Polishing', '800');
        $this->postJson("{$base}/treatments", ['treatment_ids' => [$rct->id, $scaling->id], 'teeth' => [16, 17], 'status' => 'planned'])->assertOk()->assertJsonCount(3, 'state.treatments');

        $this->putJson("{$base}/details", ['complaint' => 'Tooth pain', 'findings' => 'Deep caries', 'follow_up_date' => '2026-06-09'])->assertOk();
        $this->putJson("{$base}/prescription", ['items' => [$this->item($this->medicine('Paracetamol'))], 'clinical_advice' => 'Soft diet'])->assertOk()->assertJsonCount(1, 'state.prescription.items');

        $this->postJson("{$base}/complete", [])->assertUnprocessable();
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertOk()->assertJsonPath('state.draft', false);

        $prescription = Prescription::query()->firstOrFail();
        $this->assertSame(PrescriptionStatus::Approved, $prescription->status);
        $this->assertSame('Dental Caries (tooth 16, 17)', $prescription->diagnosis_text);
        $this->assertSame('2026-06-09', $prescription->follow_up_date->toDateString());
        $this->assertSame($this->doctor->id, $prescription->approved_by);
        $this->assertSame(VisitStatus::Completed, $consultation->visit->refresh()->status);
        $this->assertSame('2026-06-09', FollowUp::query()->firstOrFail()->due_date->toDateString());

        // Locked afterwards; corrections are additions.
        $this->putJson("{$base}/details", ['complaint' => 'Changed'])->assertUnprocessable();
        $this->postJson("{$base}/diagnoses", ['diagnosis_ids' => [$caries->id]])->assertUnprocessable();
        $this->putJson("{$base}/prescription", ['items' => []])->assertUnprocessable();
        $this->post("{$base}/addenda", ['body' => 'Correction'])->assertSessionHasNoErrors();
        $this->get($base)->assertSee('Correction');

        $pdf = $this->get("/prescriptions/{$prescription->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->get("/patients/{$consultation->patient_id}/timeline")->assertSee('Dental Caries')->assertSee('Prescription');
        $this->get("/patients/{$consultation->patient_id}/export")->assertOk();
    }

    public function test_allergy_conflict_blocks_approval_until_acknowledged(): void
    {
        $patient = Patient::factory()->create();
        $history = $patient->medicalHistories()->create(['recorded_by' => $this->reception->id]);
        $history->conditions()->attach(MedicalCondition::query()->where('name', 'Penicillin')->value('id'));
        $consultation = $this->consultation($patient);
        $this->diagnose($consultation);
        $base = "/consultations/{$consultation->id}";
        $this->actingAs($this->doctor);

        $this->putJson("{$base}/prescription", ['items' => [$this->item($this->medicine('Paracetamol'))]])->assertJsonCount(0, 'state.warnings');
        $items = [$this->item($this->medicine('Amoxicillin'))];
        $this->putJson("{$base}/prescription", ['items' => $items])->assertJsonCount(1, 'state.warnings');
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertUnprocessable();
        $this->assertTrue($consultation->refresh()->isDraft());
        $this->putJson("{$base}/prescription", ['items' => $items, 'allergy_acknowledged' => true]);
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertOk();
    }

    public function test_allergy_warning_covers_the_drug_family_of_a_medicine_without_keywords(): void
    {
        $patient = Patient::factory()->create();
        $history = $patient->medicalHistories()->create(['recorded_by' => $this->reception->id]);
        $history->conditions()->attach(MedicalCondition::query()->where('name', 'NSAIDs')->value('id'));
        $base = '/consultations/'.$this->consultation($patient)->id;
        $ketorolac = Medicine::query()->create(['name' => 'Ketorolac', 'strength' => '10 mg', 'is_active' => true]);
        $this->actingAs($this->doctor)->putJson("{$base}/prescription", ['items' => [$this->item($ketorolac)]])->assertJsonCount(1, 'state.warnings');
        $this->putJson("{$base}/prescription", ['items' => [$this->item($this->medicine('Azithromycin'))]])->assertJsonCount(0, 'state.warnings');
    }

    public function test_medicine_without_a_dose_cannot_be_approved(): void
    {
        $consultation = $this->consultation();
        $this->diagnose($consultation);
        $base = "/consultations/{$consultation->id}";
        $this->actingAs($this->doctor)->putJson("{$base}/prescription", ['items' => [['medicine_id' => $this->medicine('Paracetamol')->id, 'dosage' => '1 tablet']]])->assertOk();
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertUnprocessable()->assertJsonValidationErrors('prescription');
    }

    public function test_prescription_revision_keeps_the_original(): void
    {
        $consultation = $this->consultation();
        $this->diagnose($consultation);
        $base = "/consultations/{$consultation->id}";
        $this->actingAs($this->doctor)->putJson("{$base}/prescription", ['items' => [$this->item($this->medicine('Paracetamol'))]]);
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertOk();
        $original = Prescription::query()->firstOrFail();

        $this->post("/prescriptions/{$original->id}/revise", ['reason' => 'Change medicine'])->assertSessionHasNoErrors();
        $this->post("/prescriptions/{$original->id}/revise", ['reason' => 'Again'])->assertSessionHasErrors();
        $draft = Prescription::query()->latest('id')->firstOrFail();
        $this->get("/prescriptions/{$draft->id}/pdf")->assertNotFound();
        $this->putJson("{$base}/prescription", ['items' => [$this->item($this->medicine('Ibuprofen'))]])->assertOk();
        $this->post("/prescriptions/{$draft->id}/approve", ['reviewed' => 1])->assertSessionHasNoErrors();

        $this->assertSame(PrescriptionStatus::Superseded, $original->refresh()->status);
        $this->assertSame('Paracetamol', $original->items->first()->name);
        $this->assertSame('Ibuprofen', $draft->refresh()->items->first()->name);
        $this->assertSame($original->prescription_number.'-R1', $draft->prescription_number);
        $this->get("/prescriptions/{$original->id}/pdf")->assertOk();
    }

    public function test_treatment_sessions_and_status(): void
    {
        $consultation = $this->consultation();
        $base = "/consultations/{$consultation->id}";
        $rct = $this->treatment('Root Canal Treatment (RCT)');
        $this->actingAs($this->doctor)->postJson("{$base}/treatments", ['treatment_ids' => [$rct->id], 'teeth' => [36], 'status' => 'planned']);
        $treatment = $consultation->treatments()->firstOrFail();

        $this->postJson("{$base}/treatments/{$treatment->id}/sessions", ['performed_on' => '2026-06-02', 'notes' => 'Access opened', 'next_session_date' => '2026-06-08'])->assertOk()->assertJsonPath('state.treatments.0.status', 'in_progress')->assertJsonPath('state.treatments.0.next_session_date', '2026-06-08');
        $this->patchJson("{$base}/treatments/{$treatment->id}", ['follow_up_date' => '2026-07-01'])->assertOk();
        $this->assertSame(FollowUpStatus::Pending, FollowUp::query()->where('patient_treatment_id', $treatment->id)->firstOrFail()->status);
        $this->patchJson("{$base}/treatments/{$treatment->id}", ['status' => 'completed'])->assertJsonPath('state.treatments.0.next_session_date', null);
        $this->assertNotNull($treatment->refresh()->completed_at);
        $this->postJson("{$base}/treatments/{$treatment->id}/sessions", ['performed_on' => '2026-06-02'])->assertUnprocessable();
        $this->patchJson("{$base}/treatments/{$treatment->id}", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(FollowUpStatus::Cancelled, FollowUp::query()->firstOrFail()->status);
        $this->assertSame(TreatmentStatus::Cancelled, $treatment->refresh()->status);
    }

    public function test_records_of_another_patient_cannot_be_changed_through_a_consultation(): void
    {
        $first = $this->consultation();
        $second = $this->consultation();
        $this->actingAs($this->doctor)->postJson("/consultations/{$first->id}/treatments", ['treatment_ids' => [$this->treatment('Dental Filling')->id], 'teeth' => [11], 'status' => 'planned']);
        $treatment = $first->treatments()->firstOrFail();
        $this->patchJson("/consultations/{$second->id}/treatments/{$treatment->id}", ['status' => 'completed'])->assertNotFound();
        $this->postJson("/consultations/{$first->id}/diagnoses", ['diagnosis_ids' => [$this->diagnosis('Pulpitis')->id]]);
        $this->deleteJson("/consultations/{$second->id}/diagnoses/{$first->diagnoses()->value('id')}")->assertNotFound();
    }

    public function test_custom_diagnosis_joins_the_library_once(): void
    {
        $consultation = $this->consultation();
        $this->actingAs($this->doctor);
        foreach (['Dry Socket', 'dry socket'] as $name) {
            $this->postJson("/consultations/{$consultation->id}/diagnoses/custom", ['name' => $name])->assertOk()->assertJsonCount(1, 'state.diagnoses');
        }
        $this->assertSame(1, Diagnosis::query()->where('category', 'Custom')->count());
    }

    public function test_library_entries_can_be_added_edited_and_switched_off(): void
    {
        $this->actingAs($this->doctor);
        $this->post('/libraries/diagnoses', ['name' => 'Pericoronitis', 'category' => 'Gum & Periodontal'])->assertSessionHasNoErrors();
        $this->post('/libraries/diagnoses', ['name' => 'Pericoronitis'])->assertSessionHasErrors('name');
        $entry = $this->diagnosis('Pericoronitis');
        $this->put("/libraries/diagnoses/{$entry->id}", ['name' => 'Pericoronitis', 'category' => 'Eruption'])->assertSessionHasNoErrors();
        $this->post("/libraries/diagnoses/{$entry->id}/toggle");
        $this->assertFalse($entry->refresh()->is_active);
        $this->post('/libraries/medicines', ['name' => 'Paracetamol', 'strength' => '650 mg', 'form' => 'Tablet'])->assertSessionHasErrors('name');
        $this->post('/libraries/medicines', ['name' => 'Paracetamol', 'strength' => '500 mg', 'form' => 'Tablet'])->assertSessionHasNoErrors();
        $this->post('/libraries/treatments', ['name' => 'X', 'price' => 1])->assertForbidden();
        $this->post('/prescription-templates', ['name' => 'Pain relief', 'items' => [$this->item($this->medicine('Paracetamol'))]])->assertSessionHasNoErrors();
        $this->get('/prescription-templates')->assertSee('Pain relief');
    }
}
