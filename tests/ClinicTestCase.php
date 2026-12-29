<?php

namespace Tests;

use App\Enums\VisitType;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\ConsultationService;
use App\Services\VisitService;
use Database\Seeders\LibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

/** A clinic on a Tuesday morning with one doctor, one receptionist and one administrator. */
abstract class ClinicTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $doctor;

    protected User $reception;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::flush();
        Carbon::setTestNow('2026-06-02 10:05:00');
        $this->seed(LibrarySeeder::class);
        $this->doctor = User::factory()->doctor()->create();
        $this->reception = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
    }

    protected function consultation(?Patient $patient = null): Consultation
    {
        $visits = app(VisitService::class);

        return $visits->startConsultation($visits->checkIn($patient ?? Patient::factory()->create(), $this->reception, VisitType::New, 'Tooth pain'));
    }

    protected function treatment(string $name, string $price = '1000'): Treatment
    {
        $treatment = Treatment::query()->where('name', $name)->firstOrFail();
        $treatment->update(['price' => $price]);

        return $treatment;
    }

    protected function diagnosis(string $name): Diagnosis
    {
        return Diagnosis::query()->where('name', $name)->firstOrFail();
    }

    protected function diagnose(Consultation $consultation, string $name = 'Dental Caries'): void
    {
        app(ConsultationService::class)->addDiagnoses($consultation, [$this->diagnosis($name)->id], [], null, $this->doctor);
    }

    /** @return array<string, mixed> */
    protected function patientForm(array $change = []): array
    {
        return [
            'name' => 'Asha Test', 'mobile' => '98765 43210', 'age' => 34, 'gender' => 'female',
            'registered_on' => today()->toDateString(), 'consent_data' => '1', ...$change,
        ];
    }
}
