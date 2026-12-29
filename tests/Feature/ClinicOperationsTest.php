<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\FollowUpStatus;
use App\Enums\InvoiceStatus;
use App\Models\Appointment;
use App\Models\ContactLog;
use App\Models\FollowUp;
use App\Models\Invoice;
use App\Models\MessageTemplate;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\ReportService;
use Illuminate\Support\Facades\Http;
use Tests\ClinicTestCase;

class ClinicOperationsTest extends ClinicTestCase
{
    /** @return array<string, mixed> */
    private function booking(Patient $patient, array $change = []): array
    {
        return ['patient_id' => $patient->id, 'date' => '2026-06-03', 'time' => '11:00', 'duration' => 30, 'type' => 'new', ...$change];
    }

    public function test_the_same_time_cannot_be_booked_twice(): void
    {
        [$first, $second] = Patient::factory()->count(2)->create();
        $this->actingAs($this->reception);
        $this->post('/appointments', $this->booking($first, ['duration' => 60]))->assertSessionHasNoErrors();
        $this->post('/appointments', $this->booking($second))->assertSessionHasErrors('time');
        $this->post('/appointments', $this->booking($second, ['time' => '11:30']))->assertSessionHasErrors('time');
        $this->post('/appointments', $this->booking($second, ['time' => '10:30', 'duration' => 45]))->assertSessionHasErrors('time');
        $this->post('/appointments', $this->booking($second, ['time' => '12:00']))->assertSessionHasNoErrors();

        // Moving onto a taken time fails, cancelling frees it.
        $appointments = Appointment::query()->orderBy('starts_at')->get();
        $this->put("/appointments/{$appointments[1]->id}", $this->booking($second, ['time' => '11:15']))->assertSessionHasErrors('time');
        $this->post("/appointments/{$appointments[0]->id}/close", ['status' => 'cancelled', 'cancel_reason' => 'Patient request'])->assertSessionHasNoErrors();
        $this->put("/appointments/{$appointments[1]->id}", $this->booking($second, ['time' => '11:15']))->assertSessionHasNoErrors();
        $this->put("/appointments/{$appointments[0]->id}", $this->booking($first, ['time' => '15:00']))->assertSessionHasErrors();
    }

    public function test_bookings_respect_clinic_hours(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception);
        foreach ([['time' => '09:00'], ['time' => '19:45'], ['date' => '2026-06-07'], ['date' => '2026-06-02', 'time' => '10:00'], ['date' => '2026-06-01']] as $change) {
            $this->post('/appointments', $this->booking($patient, $change))->assertSessionHasErrors();
        }
        $this->getJson('/appointments/slots?date=2026-06-07')->assertExactJson([]);
        $this->getJson('/appointments/slots?date=2026-06-02')->assertJsonPath('0', ['time' => '10:00', 'free' => false])->assertJsonPath('1.free', true);
        foreach (['day', 'week', 'month'] as $view) {
            $this->get("/appointments?view={$view}")->assertOk();
        }
    }

    public function test_check_in_links_the_appointment_and_numbers_the_queue(): void
    {
        [$booked, $walkIn] = Patient::factory()->count(2)->create();
        $this->actingAs($this->reception)->post('/appointments', $this->booking($booked, ['date' => '2026-06-02', 'complaint' => 'Swelling']))->assertSessionHasNoErrors();
        $this->post("/patients/{$booked->id}/visits", ['type' => 'new'])->assertSessionHasNoErrors();
        $this->post("/patients/{$walkIn->id}/visits", ['type' => 'new'])->assertSessionHasNoErrors();
        $this->post("/patients/{$walkIn->id}/visits", ['type' => 'new'])->assertSessionHasErrors('patient');
        $this->assertSame([1, 2], Visit::query()->orderBy('id')->pluck('token_number')->all());
        $this->assertSame('Swelling', Visit::query()->oldest('id')->first()->complaint);
        $this->assertSame(AppointmentStatus::CheckedIn, Appointment::query()->oldest('id')->first()->status);

        $this->get('/reception')->assertSee($booked->name);
        $this->actingAs($this->doctor)->get('/doctor')->assertSee($walkIn->name)->assertSee('Start consultation');
        $this->post('/visits/'.Visit::query()->oldest('id')->first()->id.'/start')->assertRedirect();
        $this->actingAs($this->reception)->post('/visits/'.Visit::query()->oldest('id')->first()->id.'/cancel')->assertSessionHasErrors('visit');
    }

    public function test_follow_up_is_booked_released_and_completed(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception)->post("/patients/{$patient->id}/follow-ups", ['due_date' => '2026-06-03', 'reason' => 'Review']);
        $followUp = FollowUp::query()->firstOrFail();
        $this->get('/follow-ups?tab=tomorrow')->assertSee($patient->name);
        $this->get('/follow-ups?tab=today')->assertDontSee($patient->name.'</a>', false);
        $this->post('/appointments', $this->booking($patient, ['follow_up_id' => $followUp->id, 'type' => 'follow_up']))->assertSessionHasNoErrors();
        $this->assertSame(FollowUpStatus::Booked, $followUp->refresh()->status);
        $this->post("/appointments/{$followUp->appointment_id}/close", ['status' => 'cancelled']);
        $this->assertSame(FollowUpStatus::Pending, $followUp->refresh()->status);

        $this->travel(3)->days();
        $this->flushSession();
        $this->actingAs($this->reception)->get('/follow-ups?tab=overdue')->assertSee($patient->name);
        $this->post("/follow-ups/{$followUp->id}/contact", ['channel' => 'call', 'outcome' => 'Confirmed'])->assertSessionHasNoErrors();
        $this->put("/follow-ups/{$followUp->id}", ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->put("/follow-ups/{$followUp->id}", ['status' => 'cancelled'])->assertStatus(409);
    }

    public function test_invoice_totals_partial_payment_and_receipts(): void
    {
        $consultation = $this->consultation();
        $patient = $consultation->patient;
        $this->actingAs($this->doctor)->postJson("/consultations/{$consultation->id}/treatments", ['treatment_ids' => [$this->treatment('Dental Filling', '1200.50')->id], 'teeth' => [14, 15], 'status' => 'completed']);
        $ids = $patient->treatments()->pluck('id')->all();

        $this->actingAs($this->reception)->get("/patients/{$patient->id}/invoices/create")->assertOk()->assertSee('Dental Filling');
        $form = ['consultation_charge' => 300, 'treatment_ids' => $ids, 'additional' => [['description' => 'X-ray', 'amount' => 150]], 'discount' => 51, 'amount_paid' => 1000, 'method' => 'upi', 'reference' => 'UPI1', 'visit_id' => $consultation->visit_id];
        $this->post("/patients/{$patient->id}/invoices", [...$form, 'discount' => 99999])->assertSessionHasErrors('discount');
        $this->post("/patients/{$patient->id}/invoices", $form)->assertSessionHasNoErrors();
        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame(['INV/2026-27/00001', '2851.00', '2800.00', '1000.00', '1800.00'], [$invoice->invoice_number, $invoice->subtotal, $invoice->total, $invoice->amount_paid, $invoice->balance()]);
        $this->assertSame(InvoiceStatus::Partial, $invoice->status);

        // Treatments cannot be billed twice, nor repriced after billing.
        $this->post("/patients/{$patient->id}/invoices", $form)->assertSessionHasErrors('treatment_ids');
        $this->assertSame(1, Invoice::query()->count());
        $this->actingAs($this->doctor)->patchJson("/consultations/{$consultation->id}/treatments/{$ids[0]}", ['charges' => 1])->assertUnprocessable();

        $this->actingAs($this->reception)->post("/invoices/{$invoice->id}/payments", ['amount' => 1800.01, 'method' => 'cash', 'idempotency_key' => 'a'])->assertSessionHasErrors('amount');
        foreach ([1, 2] as $click) {
            $this->post("/invoices/{$invoice->id}/payments", ['amount' => 500, 'method' => 'cash', 'idempotency_key' => 'same'])->assertSessionHasNoErrors();
        }
        $this->assertSame('1300.00', $invoice->refresh()->balance());
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 1300, 'method' => 'card', 'idempotency_key' => 'last']);
        $this->assertSame(InvoiceStatus::Paid, $invoice->refresh()->status);
        $this->assertSame('0.00', $patient->outstandingBalance());

        $this->get("/invoices/{$invoice->id}")->assertOk();
        $this->get("/invoices/{$invoice->id}/pdf")->assertHeader('Content-Type', 'application/pdf');
        $this->get('/payments/'.Payment::query()->value('id').'/receipt')->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_only_administrators_void_payments_and_cancel_invoices(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs($this->reception)->post("/patients/{$patient->id}/invoices", ['consultation_charge' => 300, 'amount_paid' => 300, 'method' => 'cash']);
        [$invoice, $payment] = [Invoice::query()->firstOrFail(), Payment::query()->firstOrFail()];
        $this->post("/payments/{$payment->id}/void", ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->post("/invoices/{$invoice->id}/cancel", ['reason' => 'Mistake'])->assertSessionHasErrors('reason');
        $this->post("/payments/{$payment->id}/void", ['reason' => 'Wrong amount'])->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->refresh()->status);
        $this->post("/invoices/{$invoice->id}/cancel", ['reason' => 'Mistake'])->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Cancelled, $invoice->refresh()->status);
        $this->assertSame('0.00', $patient->outstandingBalance());
    }

    public function test_every_report_opens_and_exports(): void
    {
        $consultation = $this->consultation(Patient::factory()->create(['name' => '=1+1 Formula']));
        $this->diagnose($consultation);
        $this->actingAs($this->doctor)->postJson("/consultations/{$consultation->id}/treatments", ['treatment_ids' => [$this->treatment('Dental Filling')->id], 'teeth' => [14], 'status' => 'completed']);
        $this->postJson("/consultations/{$consultation->id}/complete", ['reviewed' => true])->assertOk();
        $this->actingAs($this->reception)->post("/patients/{$consultation->patient_id}/invoices", ['consultation_charge' => 300, 'amount_paid' => 100, 'method' => 'cash']);

        $this->actingAs($this->admin)->get('/reports')->assertOk()->assertSee('₹100');
        $this->get('/reports?from=2026-01-01&to=2026-06-30')->assertOk();
        foreach (array_keys(ReportService::REPORTS) as $key) {
            $this->get("/reports/{$key}")->assertOk();
            $this->get("/reports/{$key}?format=pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $file = $this->get("/reports/{$key}?format=xlsx")->assertOk()->baseResponse->getFile()->getPathname();
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($file));
            $this->assertStringNotContainsString('<f>', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $zip->close();
        }
        $service = app(ReportService::class);
        $this->assertSame(['Total', 1, 100.0, 0, 0, 0, 100.0], array_map(fn ($v) => is_float($v) && $v == 0 ? 0 : (is_int($v) && $v === 100 ? 100.0 : $v), $service->build('daily-revenue', today(), today())['totals']));
        $this->assertEquals(200, $service->build('pending-payments', today(), today())['totals'][7]);
        $this->assertCount(1, $service->build('completed-treatments', today(), today())['rows']);
    }

    public function test_reminders_go_only_to_consenting_patients_and_only_once(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        foreach (['whatsapp_enabled' => '1', 'whatsapp_phone_number_id' => '123', 'whatsapp_access_token' => 'token'] as $key => $value) {
            Setting::put($key, $value);
        }
        MessageTemplate::query()->where('purpose', 'follow_up')->update(['provider_template' => 'follow_up_reminder']);
        [$yes, $no] = Patient::factory()->count(2)->create();
        $yes->consents()->create(['purpose' => 'whatsapp', 'granted' => true, 'given_by' => 'Self', 'method' => 'verbal', 'recorded_by' => $this->reception->id]);
        foreach ([$yes, $no] as $patient) {
            $patient->followUps()->create(['due_date' => '2026-06-03', 'status' => 'pending', 'created_by' => $this->doctor->id]);
        }

        $this->artisan('clinic:send-reminders')->assertSuccessful();
        $this->artisan('clinic:send-reminders')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['to'] === '91'.$yes->mobile && $request['template']['components'][0]['parameters'][0]['text'] === $yes->name);
        $this->assertSame('sent', ContactLog::query()->sole()->outcome);
    }

    public function test_settings_are_saved(): void
    {
        $values = collect(config('clinic.defaults'))->only(['patient_prefix', 'invoice_prefix', 'receipt_prefix', 'prescription_prefix', 'opening_time', 'closing_time', 'slot_minutes', 'session_timeout_minutes', 'consent_notice', 'reminder_days_before', 'backup_retention_days'])->all();
        $this->actingAs($this->admin)->put('/admin/settings', [...$values, 'clinic_name' => 'Test Dental', 'new_consultation_fee' => 400, 'follow_up_consultation_fee' => 200, 'working_days' => [1, 2, 3], 'reception_can_print_prescriptions' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['Test Dental', '400', '1,2,3', '1'], [Setting::get('clinic_name'), Setting::get('new_consultation_fee'), Setting::get('working_days'), Setting::get('reception_can_print_prescriptions')]);
        $this->assertTrue($this->reception->can('prescriptions.print'));
    }

    public function test_doctor_dashboard_shows_every_figure_and_todays_scheduled_treatments(): void
    {
        $consultation = $this->consultation();
        $filling = $this->treatment('Dental Filling');
        $crown = $this->treatment('Crown Placement');
        $this->actingAs($this->doctor)->postJson("/consultations/{$consultation->id}/treatments", ['treatment_ids' => [$filling->id, $crown->id], 'teeth' => [16], 'status' => 'planned'])->assertOk();
        $consultation->patient->treatments()->update(['next_session_date' => today()->toDateString()]);
        $this->post('/appointments', ['patient_id' => $consultation->patient_id, 'date' => today()->toDateString(), 'time' => '12:00', 'duration' => 30, 'type' => 'follow_up', 'treatment_id' => $filling->id])->assertSessionHasNoErrors();

        $page = $this->get('/doctor')->assertOk()->assertSee('Session due, not booked');
        $stats = collect($page->viewData('stats'))->mapWithKeys(fn (array $stat) => [$stat[0] => $stat[1]])->all();
        // The filling is booked and due on the same day, so it counts once.
        $this->assertSame(['Appointments today' => 1, 'New patients' => 1, 'Follow-up patients' => 0, 'Waiting' => 0, 'Treatments today' => 2, 'Pending sessions' => 2, 'Overdue follow-ups' => 0], $stats);
    }

    public function test_patient_file_shows_the_dental_chart_to_the_doctor_only(): void
    {
        $consultation = $this->consultation();
        $this->actingAs($this->doctor)->postJson("/consultations/{$consultation->id}/diagnoses", ['diagnosis_ids' => [$this->diagnosis('Dental Caries')->id], 'teeth' => [16]])->assertOk();
        $file = "/patients/{$consultation->patient_id}";
        $chart = $this->get($file)->assertOk()->assertSee('id="patient-chart"', false)->viewData('chart');
        $this->assertSame('Dental Caries', $chart['toothDiagnoses']->{16}[0]['name']);
        $this->actingAs($this->reception)->get($file)->assertOk()->assertDontSee('patient-chart');
    }
}
