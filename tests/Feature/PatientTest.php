<?php

namespace Tests\Feature;

use App\Enums\ConsentPurpose;
use App\Models\MedicalCondition;
use App\Models\Patient;
use App\Models\Setting;
use App\Support\Mobile;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Tests\ClinicTestCase;

class PatientTest extends ClinicTestCase
{
    public function test_registration_assigns_an_id_and_stores_history_and_consent(): void
    {
        $diabetes = MedicalCondition::query()->where('name', 'Diabetes')->firstOrFail();
        $penicillin = MedicalCondition::query()->where('name', 'Penicillin')->firstOrFail();
        $this->actingAs($this->reception)->post('/patients', $this->patientForm([
            'condition_ids' => [$diabetes->id, $penicillin->id], 'other_allergies' => 'Dust, Eggs', 'consent_whatsapp' => '1',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $patient = Patient::query()->firstOrFail();
        $this->assertSame('PDC-00001', $patient->patient_code);
        $this->assertSame('9876543210', $patient->mobile);
        $this->assertSame(34, $patient->age());
        $this->assertSame(['Penicillin', 'Dust', 'Eggs'], $patient->latestHistory->allergyNames()->all());
        $this->assertTrue($patient->hasConsent(ConsentPurpose::Whatsapp));
        $this->assertFalse($patient->hasConsent(ConsentPurpose::Treatment));

        $this->post('/patients', $this->patientForm(['name' => 'Other Person', 'mobile' => '9123456780']))->assertSessionHasNoErrors();
        $this->assertSame('PDC-00002', Patient::query()->latest('id')->first()->patient_code);
    }

    public function test_required_fields_consent_and_guardian(): void
    {
        $this->actingAs($this->reception);
        $this->post('/patients', [])->assertSessionHasErrors(['name', 'age', 'gender', 'registered_on', 'consent_data']);
        $this->post('/patients', $this->patientForm(['mobile' => '12345']))->assertSessionHasErrors('mobile');
        $this->post('/patients', $this->patientForm(['age' => 9]))->assertSessionHasErrors('guardian_name');
        $this->post('/patients', $this->patientForm(['age' => 9, 'guardian_name' => 'Parent Test', 'guardian_relation' => 'Mother']))->assertSessionHasNoErrors();
        $consent = Patient::query()->firstOrFail()->consents()->firstOrFail();
        $this->assertSame(['Parent Test', 'Mother'], [$consent->given_by, $consent->relationship]);
    }

    public function test_likely_duplicates_must_be_confirmed(): void
    {
        $existing = Patient::factory()->create(['name' => 'Asha Test', 'mobile' => '9876543210', 'date_of_birth' => today()->subYears(34)]);
        $this->actingAs($this->reception);
        $this->post('/patients', $this->patientForm(['name' => 'Family Member']))->assertSessionHas('duplicates');
        $this->post('/patients', $this->patientForm(['name' => 'asha test', 'mobile' => '9000000001']))->assertSessionHas('duplicates');
        $this->assertSame(1, Patient::query()->count());
        $this->getJson('/patients/duplicates?mobile=%2B91+98765+43210')->assertJsonPath('0.code', $existing->patient_code);
        $this->post('/patients', $this->patientForm(['name' => 'Family Member', 'confirm_duplicate' => 1]))->assertSessionMissing('duplicates');
        $this->assertSame(2, Patient::query()->count());
    }

    public function test_search_by_name_mobile_and_id(): void
    {
        $patient = Patient::factory()->create(['name' => 'Asha Kumari', 'mobile' => '9876543210', 'patient_code' => 'PDC-00042']);
        Patient::factory()->create(['name' => 'Someone Else', 'mobile' => '9111111111']);
        $this->actingAs($this->reception);
        foreach (['asha', '98765', '+91 9876543210', 'pdc-00042'] as $term) {
            $this->getJson('/patients/search?q='.urlencode($term))->assertJsonCount(1)->assertJsonPath('0.id', $patient->id);
        }
        $this->getJson('/patients/search?q='.urlencode('%%'))->assertJsonCount(0);
    }

    public function test_history_and_vitals_are_versioned(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception);
        $this->post("/patients/{$patient->id}/history", ['notes' => 'First'])->assertSessionHasNoErrors();
        $this->post("/patients/{$patient->id}/history", ['notes' => 'Second'])->assertSessionHasNoErrors();
        $this->assertSame(2, $patient->medicalHistories()->count());
        $this->assertSame('Second', $patient->latestHistory->notes);

        $this->post("/patients/{$patient->id}/vitals", ['systolic' => 80, 'diastolic' => 120])->assertSessionHasErrors('diastolic');
        $this->post("/patients/{$patient->id}/vitals", [])->assertSessionHasErrors();
        $this->post("/patients/{$patient->id}/vitals", ['systolic' => 120, 'diastolic' => 80, 'pulse' => 72, 'temperature' => 98.6, 'oxygen_saturation' => 98])->assertSessionHasNoErrors();
        $this->assertSame('120/80', $patient->latestVitals->bloodPressure());
    }

    public function test_editing_keeps_an_estimated_birth_date_until_the_age_changes(): void
    {
        $this->actingAs($this->reception)->post('/patients', $this->patientForm());
        $patient = Patient::query()->firstOrFail();
        $born = $patient->date_of_birth->toDateString();
        $this->travel(100)->days();
        $this->flushSession();
        $this->actingAs($this->reception)->put("/patients/{$patient->id}", $this->patientForm(['name' => 'Asha Renamed']))->assertSessionHasNoErrors();
        $patient->refresh();
        $this->assertSame([$born, true, 'Asha Renamed'], [$patient->date_of_birth->toDateString(), $patient->dob_is_estimated, $patient->name]);
    }

    public function test_consent_can_be_withdrawn(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception);
        foreach ([1, 0] as $granted) {
            $this->post("/patients/{$patient->id}/consents", ['purpose' => 'whatsapp', 'granted' => $granted, 'given_by' => 'Self', 'relationship' => 'Self', 'method' => 'verbal'])->assertSessionHasNoErrors();
            $this->assertSame((bool) $granted, $patient->hasConsent(ConsentPurpose::Whatsapp));
        }
        $this->assertSame(2, $patient->consents()->count());
    }

    public function test_money_and_mobile_formats(): void
    {
        $this->assertSame('₹12,34,567.50', Money::format('1234567.5'));
        $this->assertSame('₹999', Money::format(999));
        $this->assertSame('-₹1,000', Money::format(-1000));
        $this->assertSame('9876543210', Mobile::normalise('+91-98765 43210'));
        $this->assertSame('9876543210', Mobile::normalise('09876543210'));
        $this->assertSame('+447911123456', Mobile::normalise('+44 7911 123456'));
        $this->assertSame('919876543210', Mobile::international('9876543210'));
    }

    public function test_the_notice_names_the_privacy_contact_and_is_stored_with_the_consent(): void
    {
        Setting::put('privacy_contact', 'Privacy Desk, 0000 000000');
        $this->actingAs($this->reception)->get('/patients/create')->assertSee('Privacy Desk, 0000 000000');
        $this->post('/patients', $this->patientForm())->assertSessionHasNoErrors();
        $this->assertStringContainsString('Privacy Desk', Patient::query()->firstOrFail()->consents()->firstOrFail()->notice_text);
    }

    public function test_administrator_can_register_and_correct_a_patient_but_not_start_a_visit(): void
    {
        $this->actingAs($this->admin)->get('/patients')->assertOk()->assertSee('Register new patient');
        $this->get('/patients/create?visit=1')->assertOk()->assertSee('Register patient')->assertDontSee('Register and continue');
        $this->post('/patients', $this->patientForm(['visit_type' => 'new']))->assertSessionHasNoErrors();
        $patient = Patient::query()->sole();
        $this->assertSame(0, $patient->visits()->count());
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('Edit details');
        $this->get("/patients/{$patient->id}/edit")->assertOk();
        $this->get('/visits/new')->assertForbidden();
    }

    public function test_registration_needs_only_name_age_gender_and_consent(): void
    {
        $this->actingAs($this->reception)->post('/patients', $this->patientForm(['mobile' => '']))->assertSessionHasNoErrors();
        $patient = Patient::query()->sole();
        $this->assertNull($patient->mobile);
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('No mobile');
        $this->get('/patients')->assertOk()->assertSee('No mobile');
        $this->getJson('/patients/search?q=asha')->assertOk()->assertJsonPath('0.mobile', 'No mobile');

        $this->post("/patients/{$patient->id}/follow-ups", ['due_date' => today()->addDay()->toDateString(), 'reason' => 'Check'])->assertSessionHasNoErrors();
        $this->get('/follow-ups?tab=tomorrow')->assertOk()->assertSee('No mobile number is recorded');

        // Two people without a number are not mistaken for each other.
        $this->post('/patients', $this->patientForm(['mobile' => '', 'name' => 'Someone Else']))->assertSessionHasNoErrors();
        $this->assertSame(2, Patient::query()->count());
        $this->post('/patients', $this->patientForm(['mobile' => '123', 'name' => 'Wrong Number']))->assertSessionHasErrors('mobile');
    }

    public function test_registration_keeps_vitals_sensitivity_and_allergies(): void
    {
        $this->actingAs($this->reception)->get('/patients/create')->assertOk()
            ->assertSeeInOrder(['Full name', 'Gender', 'Mobile number', 'Area / address', 'Conditions diagnosed', 'Medicines currently taking', 'Blood pressure', 'Triggers', 'Location &amp; severity', 'Allergens', 'Reaction notes', 'Register patient'], false);
        $this->post('/patients', $this->patientForm([
            'systolic' => '120', 'diastolic' => '80', 'sensitivities' => 'Cold', 'sensitivity_notes' => 'Lower left, mild', 'other_allergies' => 'Iodine',
        ]))->assertSessionHasNoErrors();
        $patient = Patient::query()->sole();
        $this->assertSame('Lower left, mild', $patient->latestHistory->sensitivity_notes);
        $this->assertStringNotContainsString('Lower left', DB::table('medical_histories')->value('sensitivity_notes'));
        $this->assertSame('120/80', $patient->latestVitals->bloodPressure());
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('Lower left, mild')->assertSee('Allergy: Iodine');
    }

    public function test_none_known_is_an_answer_and_not_an_allergy(): void
    {
        $this->actingAs($this->reception)->post('/patients', $this->patientForm(['other_allergies' => 'None known', 'sensitivities' => 'None']))->assertSessionHasNoErrors();
        $patient = Patient::query()->sole();
        $history = $patient->latestHistory;
        $this->assertCount(0, $history->allergyNames());
        $this->assertSame([], $history->sensitivityNames());
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('No known allergies')->assertDontSee('Allergy: None');
    }
}
