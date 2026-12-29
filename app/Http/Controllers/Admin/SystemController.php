<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\ContactLog;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SystemController extends Controller
{
    public function audit(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date'], 'user' => ['nullable', 'integer'], 'patient' => ['nullable', 'string', 'max:30']]);

        return view('admin.audit', [
            'logs' => AuditLog::query()->with(['user', 'patient'])
                ->when($request->input('user'), fn ($q, $id) => $q->where('user_id', $id))
                ->when($request->input('action'), fn ($q, $action) => $q->where('action', $action))
                ->when($request->input('date'), fn ($q, $date) => $q->whereDate('created_at', $date))
                ->when($request->input('patient'), fn ($q, $code) => $q->whereHas('patient', fn ($p) => $p->where('patient_code', $code)))
                ->latest('id')->paginate(50)->withQueryString(),
            'users' => User::query()->orderBy('name')->pluck('name', 'id'),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function messages(): View
    {
        return view('admin.messages', ['logs' => ContactLog::query()->with(['patient', 'user', 'template'])->latest('id')->paginate(50)]);
    }

    public function backups(): View
    {
        return view('admin.backups', ['backups' => Backup::query()->with('creator')->latest('id')->paginate(30)]);
    }

    public function createBackup(Request $request, BackupService $service): RedirectResponse
    {
        return $this->attempt($service, function () use ($request, $service): RedirectResponse {
            $service->create('manual', $request->user());

            return back()->with('status', 'Backup created and verified.');
        });
    }

    public function downloadBackup(Backup $backup, BackupService $service): BinaryFileResponse|RedirectResponse
    {
        return $this->attempt($service, function () use ($backup, $service): BinaryFileResponse {
            $file = $service->fetch($backup);
            AuditLog::record('exported', "Backup {$backup->filename} downloaded", $backup);

            return response()->download($file, $backup->filename)->deleteFileAfterSend();
        });
    }

    public function restore(Request $request, BackupService $service): RedirectResponse
    {
        $request->validate([
            'backup_id' => ['nullable', 'required_without:file', 'exists:backups,id'],
            'file' => ['nullable', 'required_without:backup_id', 'file', 'max:1048576'],
            'confirmation' => ['required', 'in:RESTORE'],
            'password' => ['required', 'current_password'],
        ], ['confirmation.in' => 'Type RESTORE to confirm.']);

        return $this->attempt($service, function () use ($request, $service): RedirectResponse {
            $stored = $request->input('backup_id') ? $service->fetch(Backup::findOrFail($request->input('backup_id'))) : null;
            try {
                $rows = $service->restore($stored ?? $request->file('file')->getRealPath(), $request->user());
            } finally {
                if ($stored) {
                    @unlink($stored);
                }
            }
            Auth::guard('web')->forgetUser();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', "Restored {$rows} records. Sign in again.");
        });
    }

    private function attempt(BackupService $service, callable $work): mixed
    {
        set_time_limit(600);
        try {
            return $work();
        } catch (Throwable $error) {
            report($error);

            return back()->withErrors(['backup' => $service->describe($error)]);
        }
    }
}
