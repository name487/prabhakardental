<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\LibraryController;
use App\Models\Invoice;
use App\Models\MedicalCondition;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Setting;
use Tests\ClinicTestCase;

/** Opens every screen with realistic records in place, so template errors cannot slip through. */
class PagesTest extends ClinicTestCase
{
    public function test_every_screen_renders_with_data(): void
    {
        Setting::put('clinic_logo', 'data:image/png;base64,'.base64_encode(file_get_contents(base_path('tests/fixtures/logo.png'))));
        $patient = Patient::factory()->create(['name' => "O'Brien <b>\"Test\"</b>", 'date_of_birth' => today()->subYears(8), 'guardian_name' => 'Parent']);
        $history = $patient->medicalHistories()->create(['other_allergies' => 'Dust', 'recorded_by' => $this->reception->id]);
        $history->conditions()->attach(MedicalCondition::query()->pluck('id')->take(3));
        $consultation = $this->consultation($patient);
        $base = "/consultations/{$consultation->id}";
        $medicine = Medicine::query()->first();

        $this->actingAs($this->reception);
        $this->post("/patients/{$patient->id}/vitals", ['systolic' => 120, 'diastolic' => 80])->assertSessionHasNoErrors();
        $this->post("/patients/{$patient->id}/follow-ups", ['due_date' => today()->toDateString()]);
        $this->post('/appointments', ['patient_id' => $patient->id, 'date' => '2026-06-02', 'time' => '12:00', 'duration' => 30, 'type' => 'new', 'treatment_id' => $this->treatment('Dental Filling')->id])->assertSessionHasNoErrors();
        $this->post("/patients/{$patient->id}/consents", ['purpose' => 'whatsapp', 'granted' => 1, 'given_by' => 'Parent', 'relationship' => 'Mother', 'method' => 'verbal']);

        $this->actingAs($this->doctor);
        $this->postJson("{$base}/treatments", ['treatment_ids' => [$this->treatment('Dental Filling')->id], 'teeth' => [54], 'status' => 'in_progress'])->assertOk();
        $this->postJson("{$base}/diagnoses", ['diagnosis_ids' => [$this->diagnosis('Pulpitis')->id], 'teeth' => [54]])->assertOk();
        $this->post('/prescription-templates', ['name' => 'Set', 'items' => [['medicine_id' => $medicine->id]]]);
        $this->assertScreens(['/doctor', '/patients', "/patients/{$patient->id}", "/patients/{$patient->id}/edit", "/patients/{$patient->id}/timeline", $base, '/prescription-templates', '/libraries/diagnoses', '/libraries/medicines', '/libraries/medical-conditions', '/libraries/tooth-conditions', '/libraries/options?group=dosage', '/password']);
        $this->get('/doctor', ['X-Background' => '1'])->assertOk()->assertDontSee('<html', false);
        $this->postJson("{$base}/complete", ['reviewed' => true])->assertOk();
        $this->assertScreens([$base, '/doctor']);

        $this->actingAs($this->reception);
        $this->assertScreens(["/patients/{$patient->id}/invoices/create", '/reception', '/patients/create', '/appointments/create', "/appointments/create?patient={$patient->id}", '/appointments/1', '/appointments/1/edit', '/follow-ups', '/follow-ups?tab=sessions', '/invoices']);
        $this->post("/patients/{$patient->id}/invoices", ['consultation_charge' => 100, 'amount_paid' => 50, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertScreens(['/invoices/'.Invoice::query()->value('id'), '/invoices?q=INV&status=outstanding', "/patients/{$patient->id}"]);

        $this->actingAs($this->admin);
        $this->post('/admin/backups');
        $this->assertScreens(['/reports', '/admin/users', '/admin/settings', '/admin/audit', '/admin/messages', '/admin/backups', "/patients/{$patient->id}", '/invoices/1', ...array_map(fn ($key) => "/libraries/{$key}", array_keys(LibraryController::definitions()))]);
    }

    /** @param list<string> $paths */
    private function assertScreens(array $paths): void
    {
        foreach ($paths as $path) {
            $response = $this->get($path);
            $this->assertSame(200, $response->getStatusCode(), $path.': '.mb_substr((string) $response->exception?->getMessage(), 0, 300));
            $this->assertStringNotContainsString('<b>"Test"', $response->getContent(), $path);
            $this->assertStringNotContainsString('@endif', $response->getContent(), $path);
            $this->assertStringNotContainsString('@money', $response->getContent(), $path);
        }
    }
}
