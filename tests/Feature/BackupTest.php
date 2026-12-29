<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Patient;
use App\Services\BackupService;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\ClinicTestCase;

class BackupTest extends ClinicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_backup_and_restore_round_trip(): void
    {
        $consultation = $this->consultation(Patient::factory()->create(['name' => 'Kept Patient', 'address' => 'Encrypted address']));
        $service = app(BackupService::class);
        $backup = $service->create('manual', $this->admin);
        $contents = Storage::disk('local')->get($service->path($backup));
        $this->assertStringNotContainsString('Kept Patient', $contents);
        $this->assertStringNotContainsString('Kept Patient', (string) @gzdecode(substr($contents, 9)));

        Patient::factory()->create(['name' => 'Added Later']);
        $consultation->patient->update(['name' => 'Changed Later']);

        $this->actingAs($this->admin)->post('/admin/backups/restore', ['backup_id' => $backup->id, 'confirmation' => 'RESTORE', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/admin/backups/restore', ['backup_id' => $backup->id, 'confirmation' => 'RESTORE', 'password' => 'password'])->assertRedirect('/login');

        $this->assertGuest();
        $this->assertSame(['Kept Patient'], Patient::query()->pluck('name')->all());
        $this->assertSame('Encrypted address', Patient::query()->oldest('id')->first()->address);
        $this->assertDatabaseCount('visits', 1);
        $this->assertSame(['manual', 'pre-restore'], Backup::query()->orderBy('id')->pluck('trigger')->all());
        $this->assertTrue(AuditLog::query()->where('action', 'restore')->exists());
        Patient::factory()->create();
    }

    public function test_damaged_cut_off_or_foreign_files_change_nothing(): void
    {
        Patient::factory()->create(['name' => 'Safe']);
        $service = app(BackupService::class);
        $good = Storage::disk('local')->get($service->path($service->create('manual')));
        $flipped = $good;
        $flipped[60] = chr(ord($flipped[60]) ^ 1);

        foreach ([$flipped, substr($good, 0, -40), 'not a backup', ''] as $contents) {
            $file = tempnam(sys_get_temp_dir(), 'bad');
            file_put_contents($file, $contents);
            try {
                $service->restore($file);
                $this->fail('A bad file was accepted.');
            } catch (RuntimeException) {
                $this->assertSame('Safe', Patient::query()->value('name'));
            }
            unlink($file);
        }
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $file = tempnam(sys_get_temp_dir(), 'key');
        file_put_contents($file, $good);
        $this->expectExceptionMessage('different APP_KEY');
        $service->verify($file);
    }

    public function test_scheduled_backup_prunes_expired_files(): void
    {
        $service = app(BackupService::class);
        $old = $service->create('scheduled');
        $this->travel(31)->days();
        $this->artisan('clinic:backup')->assertSuccessful();
        $this->assertModelMissing($old);
        Storage::disk('local')->assertMissing($service->path($old));
        $this->assertSame(1, Backup::query()->count());
    }

    public function test_download_and_command_line_check(): void
    {
        $service = app(BackupService::class);
        $backup = $service->create('manual');
        $file = $this->actingAs($this->admin)->get("/admin/backups/{$backup->id}/download")->assertOk()->baseResponse->getFile()->getPathname();
        $this->artisan('clinic:restore', ['file' => $file, '--check' => true])->assertSuccessful();
        $this->actingAs($this->reception)->get("/admin/backups/{$backup->id}/download")->assertForbidden();
    }
}
