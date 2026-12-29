<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ClinicTestCase;

class SecurityTest extends ClinicTestCase
{
    public function test_sign_in_is_required_and_wrong_passwords_are_limited(): void
    {
        $this->get('/patients')->assertRedirect('/login');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $this->doctor->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $this->doctor->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(5, AuditLog::query()->where('action', 'login_failed')->count());
    }

    public function test_each_role_lands_on_its_own_screen(): void
    {
        foreach ([[$this->doctor, '/doctor'], [$this->reception, '/reception'], [$this->admin, '/reports']] as [$user, $path]) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
            $this->get('/')->assertRedirect($path);
            $this->post('/logout');
        }
    }

    public function test_disabled_accounts_cannot_sign_in_and_are_signed_out(): void
    {
        $this->actingAs($this->reception)->get('/reception')->assertOk();
        $this->reception->update(['is_active' => false]);
        $this->get('/reception')->assertRedirect('/login');
        $this->post('/login', ['email' => $this->reception->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_idle_users_are_signed_out_and_background_refresh_does_not_count_as_activity(): void
    {
        $this->actingAs($this->reception)->get('/reception')->assertOk();
        $this->travel(10)->minutes();
        $this->get('/reception', ['X-Background' => '1'])->assertOk();
        $this->travel(6)->minutes();
        $this->get('/reception')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_temporary_password_must_be_changed(): void
    {
        $this->reception->update(['must_change_password' => true]);
        $this->actingAs($this->reception)->get('/reception')->assertRedirect('/password');
        $this->put('/password', ['current_password' => 'password', 'password' => 'better-pass-22', 'password_confirmation' => 'better-pass-22'])->assertRedirect('/');
        $this->get('/reception')->assertOk();
    }

    /** @return array<string, array{string, string, list<string>}> */
    public static function restrictedPages(): array
    {
        return [
            'reception dashboard' => ['get', '/reception', ['reception']],
            'doctor dashboard' => ['get', '/doctor', ['doctor']],
            'patients' => ['get', '/patients', ['reception', 'doctor', 'admin']],
            'register patient' => ['get', '/patients/create', ['reception', 'doctor', 'admin']],
            'calendar' => ['get', '/appointments', ['reception', 'doctor']],
            'invoices' => ['get', '/invoices', ['reception', 'doctor', 'admin']],
            'diagnosis library' => ['get', '/libraries/diagnoses', ['doctor', 'admin']],
            'prices' => ['get', '/libraries/treatments', ['admin']],
            'reports' => ['get', '/reports', ['admin']],
            'users' => ['get', '/admin/users', ['admin']],
            'settings' => ['get', '/admin/settings', ['admin']],
            'audit' => ['get', '/admin/audit', ['admin']],
            'backups' => ['get', '/admin/backups', ['admin']],
        ];
    }

    /** @param list<string> $allowed */
    #[DataProvider('restrictedPages')]
    public function test_pages_open_only_for_permitted_roles(string $method, string $path, array $allowed): void
    {
        foreach (['reception', 'doctor', 'admin'] as $role) {
            $this->actingAs($this->{$role})->{$method}($path)->assertStatus(in_array($role, $allowed, true) ? 200 : 403);
        }
    }

    public function test_reception_cannot_reach_clinical_records(): void
    {
        $consultation = $this->consultation();
        $this->actingAs($this->reception)->get("/consultations/{$consultation->id}")->assertForbidden();
        $this->postJson("/consultations/{$consultation->id}/complete", ['reviewed' => true])->assertForbidden();
        $consultation->update(['notes' => 'SECRET NOTE']);
        $this->get("/patients/{$consultation->patient_id}")->assertOk()->assertDontSee('SECRET NOTE')->assertDontSee('Consultations &amp; treatment', false);
        $this->get("/patients/{$consultation->patient_id}/timeline")->assertOk()->assertDontSee('Consultation in progress');
    }

    public function test_doctor_with_administrator_access_gets_both(): void
    {
        $this->doctor->update(['is_admin' => true]);
        $this->actingAs($this->doctor)->get('/reports')->assertOk();
        $this->get('/doctor')->assertOk();
    }

    public function test_only_one_doctor_and_at_least_one_administrator(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/users', ['name' => 'Second', 'email' => 'second@example.test', 'password' => 'temporary-11', 'role' => 'doctor', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->put("/admin/users/{$this->admin->id}", ['name' => 'A', 'email' => $this->admin->email, 'role' => 'receptionist', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->assertSame(Role::Admin, $this->admin->refresh()->role);
        $this->post('/admin/users', ['name' => 'Desk', 'email' => 'Desk@Example.test', 'password' => 'temporary-11', 'role' => 'receptionist', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(User::query()->where('email', 'desk@example.test')->firstOrFail()->must_change_password);
    }

    public function test_sensitive_values_are_encrypted_at_rest_and_history_cannot_be_rewritten(): void
    {
        $patient = Patient::factory()->create(['address' => '12 Private Lane']);
        $this->assertStringNotContainsString('Private Lane', DB::table('patients')->value('address'));
        $this->assertStringNotContainsString('Private Lane', DB::table('audit_logs')->pluck('changes')->implode(''));

        $vitals = $patient->vitalSigns()->create(['pulse' => 80, 'recorded_by' => $this->reception->id]);
        $this->expectException(LogicException::class);
        $vitals->update(['pulse' => 90]);
    }

    public function test_changes_are_audited_and_whatsapp_token_is_never_shown(): void
    {
        $this->actingAs($this->reception);
        $patient = Patient::factory()->create(['name' => 'Before']);
        $patient->update(['name' => 'After']);
        $log = AuditLog::query()->where('action', 'updated')->where('patient_id', $patient->id)->firstOrFail();
        $this->assertSame(['old' => 'Before', 'new' => 'After'], $log->changes['name']);
        $this->assertSame($this->reception->id, $log->user_id);

        Setting::put('whatsapp_access_token', 'super-secret-token');
        $this->assertSame('super-secret-token', Setting::get('whatsapp_access_token'));
        $this->assertStringNotContainsString('super-secret', DB::table('settings')->where('key', 'whatsapp_access_token')->value('value'));
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk()->assertDontSee('super-secret-token');
        $this->get('/admin/audit')->assertOk()->assertDontSee('super-secret-token');
    }

    public function test_responses_carry_security_headers(): void
    {
        $response = $this->get('/login')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString("script-src 'self' 'unsafe-eval'", $response->headers->get('Content-Security-Policy'));
        config(['clinic.force_https' => true]);
        $this->get('http://localhost/login')->assertRedirect('https://localhost/login');
    }

    public function test_forwarded_headers_are_believed_only_from_a_trusted_proxy(): void
    {
        config(['clinic.force_https' => true]);
        $forwarded = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'];
        $this->get('http://localhost/login', $forwarded)->assertRedirect('https://localhost/login');

        config(['clinic.trusted_proxies' => '127.0.0.1']);
        (new AppServiceProvider($this->app))->boot();
        try {
            $this->get('http://localhost/login', $forwarded)->assertOk();
        } finally {
            TrustProxies::flushState();
        }
    }

    public function test_seeding_again_does_not_bring_back_edited_library_entries(): void
    {
        $count = Treatment::query()->count();
        Treatment::query()->where('name', 'Dental Filling')->firstOrFail()->update(['name' => 'Tooth-coloured Filling']);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($count, Treatment::query()->count());
    }

    public function test_background_lookups_do_not_use_up_a_confirmation_message(): void
    {
        $this->actingAs($this->reception)->post('/patients', $this->patientForm())->assertSessionHas('status');
        $this->getJson('/patients/duplicates?name=Someone')->assertOk();
        $this->get('/reception', ['X-Background' => '1'])->assertOk();
        $this->assertNotNull(session('status'));
        $this->get('/patients')->assertOk()->assertSee('registered as');
    }
}
