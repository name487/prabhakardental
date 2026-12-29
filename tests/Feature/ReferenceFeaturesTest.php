<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\LookupOption;
use App\Models\MedicalCondition;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PrescriptionTemplate;
use App\Models\Setting;
use App\Models\Treatment;
use Tests\ClinicTestCase;

class ReferenceFeaturesTest extends ClinicTestCase
{
    /** @param array<string, mixed> $change */
    private function book(Patient $patient, array $change = []): Appointment
    {
        $this->actingAs($this->reception)->post('/appointments', ['patient_id' => $patient->id, 'date' => '2026-06-02', 'time' => '12:00', 'duration' => 45, 'type' => 'new', 'complaint' => 'Broken tooth', ...$change])->assertSessionHasNoErrors();

        return Appointment::query()->latest('id')->firstOrFail();
    }

    public function test_appointment_page_offers_the_right_actions_for_each_status(): void
    {
        $appointment = $this->book(Patient::factory()->create());
        $page = "/appointments/{$appointment->id}";
        $this->get($page)->assertOk()->assertSee('Broken tooth')->assertSee('Start visit')->assertSee('Cancel appointment')->assertDontSee('Book again');
        $this->post("{$page}/close", ['status' => 'cancelled', 'cancel_reason' => 'Unwell'])->assertSessionHasNoErrors();
        $this->get($page)->assertOk()->assertSee('Unwell')->assertSee('Book again')->assertDontSee('Start visit');
        $this->get("/appointments/create?again={$appointment->id}")->assertOk()->assertSee($appointment->patient->name)->assertSee('Broken tooth');
        $this->actingAs($this->admin)->get($page)->assertForbidden();
    }

    public function test_calendar_can_show_only_repeat_patients(): void
    {
        $repeat = $this->consultation();
        $this->diagnose($repeat);
        $this->actingAs($this->doctor)->postJson("/consultations/{$repeat->id}/complete", ['reviewed' => true])->assertOk();
        $new = Patient::factory()->create(['name' => 'First Timer']);
        $this->book($new, ['date' => '2026-06-03']);
        $this->book($repeat->patient, ['date' => '2026-06-03', 'time' => '15:00']);
        $this->get('/appointments?view=week&date=2026-06-03&show=repeat')->assertOk()->assertSee($repeat->patient->name)->assertDontSee('First Timer');
        $this->actingAs($this->doctor)->get('/doctor')->assertOk()->assertSee('Next 7 days')->assertSee('First Timer')->assertSee('billed');
    }

    public function test_doctor_adds_a_missing_treatment_and_medicine_on_the_spot(): void
    {
        $this->actingAs($this->doctor);
        $this->postJson('/libraries/treatments/quick', ['name' => 'Night Guard', 'price' => 2500])->assertCreated()->assertJson(['name' => 'Night Guard', 'price' => '2500.00', 'duration_minutes' => 30]);
        $this->postJson('/libraries/treatments/quick', ['name' => 'Night Guard', 'price' => 1])->assertUnprocessable();
        $this->postJson('/libraries/medicines/quick', ['name' => 'Testocillin', 'strength' => '250 mg', 'allergy_keywords' => 'penicillin'])->assertCreated()->assertJson(['label' => 'Testocillin 250 mg']);
        $this->postJson('/libraries/medicines/quick', ['name' => 'Testocillin', 'strength' => '250 mg'])->assertUnprocessable();
        $this->get('/libraries/treatments')->assertForbidden();

        $this->actingAs($this->reception);
        $this->postJson('/libraries/treatments/quick', ['name' => 'Other', 'price' => 1])->assertForbidden();
        $this->postJson('/libraries/medicines/quick', ['name' => 'Other'])->assertForbidden();
        $this->assertSame(1, Treatment::query()->where('name', 'Night Guard')->count());
    }

    public function test_only_unused_catalog_entries_can_be_deleted(): void
    {
        [$used, $templated, $unused] = Medicine::query()->limit(3)->get()->all();
        $consultation = $this->consultation();
        $this->actingAs($this->doctor)->putJson("/consultations/{$consultation->id}/prescription", ['items' => [['medicine_id' => $used->id]]])->assertOk();
        PrescriptionTemplate::create(['name' => 'Set', 'items' => [['medicine_id' => $templated->id]], 'is_active' => true]);

        $this->delete("/libraries/medicines/{$used->id}")->assertSessionHasErrors('library');
        $this->delete("/libraries/medicines/{$templated->id}")->assertSessionHasErrors('library');
        $this->delete("/libraries/medicines/{$unused->id}")->assertSessionHasNoErrors();
        $this->assertSame([$used->id, $templated->id], Medicine::query()->whereKey([$used->id, $templated->id, $unused->id])->orderBy('id')->pluck('id')->all());
        $this->delete('/libraries/treatments/'.Treatment::query()->value('id'))->assertForbidden();
    }

    public function test_payment_is_taken_from_the_visit_history(): void
    {
        $consultation = $this->consultation();
        $patient = $consultation->patient;
        $this->actingAs($this->reception)->post("/patients/{$patient->id}/invoices", [
            'visit_id' => $consultation->visit_id, 'additional' => [['description' => 'X-ray', 'quantity' => 3, 'amount' => '150.50']],
        ])->assertSessionHasNoErrors();
        $invoice = Invoice::query()->with('items')->sole();
        $this->assertSame('451.50', $invoice->total);
        $this->assertSame('X-ray × 3', $invoice->items->sole()->description);

        $page = "/patients/{$patient->id}";
        $this->get($page)->assertOk()->assertSee('Record payment')->assertSee('X-ray × 3');
        $this->from($page)->post("/invoices/{$invoice->id}/payments", ['amount' => '451.50', 'method' => 'cash', 'idempotency_key' => 'one'])->assertRedirect($page);
        $this->get($page)->assertOk()->assertDontSee('Record payment');
        $this->actingAs($this->admin)->get($page)->assertOk()->assertDontSee('Record payment');
    }

    public function test_only_a_mistaken_profile_can_be_deleted_and_only_by_the_administrator(): void
    {
        $this->actingAs($this->reception)->post('/patients', $this->patientForm(['condition_ids' => [MedicalCondition::query()->value('id')], 'other_allergies' => 'Latex']))->assertSessionHasNoErrors();
        $mistake = Patient::query()->sole();
        $url = "/patients/{$mistake->id}";
        $this->delete($url, ['confirm_code' => $mistake->patient_code])->assertForbidden();

        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('Delete permanently');
        $this->delete($url, ['confirm_code' => 'wrong'])->assertSessionHasErrors('confirm_code');
        $this->delete($url, ['confirm_code' => $mistake->patient_code])->assertSessionHasNoErrors()->assertRedirect('/patients');
        $this->assertModelMissing($mistake);
        $this->assertDatabaseCount('medical_histories', 0);
        $this->assertSame(1, AuditLog::query()->where('action', 'deleted')->where('patient_id', $mistake->id)->count());

        $treated = $this->consultation()->patient;
        $this->get("/patients/{$treated->id}")->assertOk()->assertDontSee('Delete permanently');
        $this->delete("/patients/{$treated->id}", ['confirm_code' => $treated->patient_code])->assertSessionHasErrors('confirm_code');
        $this->assertModelExists($treated);
    }

    public function test_new_visit_lists_patients_and_previews_the_chosen_file(): void
    {
        $patient = Patient::factory()->create(['name' => 'Preview Person']);
        Patient::factory()->create(['name' => 'Someone Else']);
        Patient::factory()->create(['name' => 'Preview Archived', 'archived_at' => now()]);
        $this->actingAs($this->reception)->get('/visits/new')->assertOk()->assertSee('Preview Person')->assertSee('Someone Else')->assertDontSee('Preview Archived');
        $this->get('/visits/new?q=preview')->assertOk()->assertSee('Preview Person')->assertDontSee('Someone Else');
        $this->get("/patients/{$patient->id}/summary")->assertOk()->assertSee($patient->patient_code)->assertSee('Today&#039;s vitals', false)->assertSee('Continue to billing');
        $this->assertTrue(AuditLog::query()->where('action', 'viewed')->where('patient_id', $patient->id)->exists());
        $this->actingAs($this->admin)->get("/patients/{$patient->id}/summary")->assertForbidden();
    }

    public function test_running_clinic_gains_the_new_starter_choices_once(): void
    {
        LookupOption::query()->where('value', 'Every 6 hours')->delete();
        $migration = require database_path('migrations/2026_04_01_000001_add_starter_options.php');
        $migration->up();
        $migration->up();
        $this->assertSame(1, LookupOption::query()->where('value', 'Every 6 hours')->count());
        $this->assertSame(1, LookupOption::query()->where('value', '15 days')->count());
    }

    public function test_day_calendar_marks_repeat_patients_and_prescription_prints_the_booked_visit(): void
    {
        $consultation = $this->consultation();
        $this->diagnose($consultation);
        $base = "/consultations/{$consultation->id}";
        $this->actingAs($this->doctor)->putJson("{$base}/details", ['follow_up_date' => '2026-06-09'])->assertOk();
        $this->putJson("{$base}/prescription", ['clinical_advice' => 'Soft diet'])->assertOk();
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertOk();
        $this->book($consultation->patient, ['date' => '2026-06-09', 'follow_up_id' => $consultation->refresh()->followUp->id]);

        $this->actingAs($this->doctor)->get('/appointments?view=day&date=2026-06-09')->assertOk()->assertSee('Repeat</span>', false);
        $this->get($base)->assertOk()->assertSee('Next visit: <strong>09 Jun 2026', false);
        $this->get('/prescriptions/'.$consultation->prescriptions()->sole()->id.'/pdf')->assertOk();
        Setting::put('printed_hours', '10 AM – 1 PM · 5 PM – 9 PM');
        $this->get($base)->assertSee('10 AM – 1 PM · 5 PM – 9 PM');
    }
}
