<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings');
    }

    public function update(Request $request): RedirectResponse
    {
        $flags = ['reception_can_print_prescriptions', 'whatsapp_enabled'];
        $prefix = ['required', 'regex:/^[A-Za-z0-9]{1,10}$/'];
        $data = $request->validate([
            'clinic_name' => ['required', 'string', 'max:120'],
            'clinic_address' => ['nullable', 'string', 'max:300'],
            'clinic_phone' => ['nullable', 'string', 'max:60'],
            'clinic_email' => ['nullable', 'email', 'max:150'],
            'patient_prefix' => $prefix, 'invoice_prefix' => $prefix, 'receipt_prefix' => $prefix, 'prescription_prefix' => $prefix,
            'new_consultation_fee' => ['required', 'numeric', 'between:0,999999'],
            'follow_up_consultation_fee' => ['required', 'numeric', 'between:0,999999'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'printed_hours' => ['nullable', 'string', 'max:120'],
            'slot_minutes' => ['required', 'integer', 'between:5,120'],
            'working_days' => ['required', 'array', 'min:1'], 'working_days.*' => ['integer', 'between:1,7'],
            'session_timeout_minutes' => ['required', 'integer', 'between:5,240'],
            'invoice_footer' => ['nullable', 'string', 'max:300'],
            'consent_notice' => ['required', 'string', 'max:5000'],
            'privacy_contact' => ['nullable', 'string', 'max:200'],
            'whatsapp_phone_number_id' => ['nullable', 'regex:/^\d+$/', 'max:40'],
            'whatsapp_access_token' => ['nullable', 'string', 'max:1000'],
            'reminder_days_before' => ['required', 'integer', 'between:0,30'],
            'backup_retention_days' => ['required', 'integer', 'between:1,3650'],
            'logo' => ['nullable', 'file', Rule::file()->types(['png', 'jpg', 'jpeg'])->max(500)],
            'remove_logo' => ['nullable', 'boolean'],
        ], ['*.regex' => 'Use letters and numbers only.']);

        $data['working_days'] = implode(',', $data['working_days']);
        foreach ($flags as $flag) {
            $data[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        // The saved token is never shown, so an empty box means "keep it".
        if (empty($data['whatsapp_access_token'])) {
            unset($data['whatsapp_access_token']);
        }
        // The logo lives in the database so that backups include it.
        if ($file = $request->file('logo')) {
            $data['clinic_logo'] = 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
        } elseif ($request->boolean('remove_logo')) {
            $data['clinic_logo'] = null;
        }
        unset($data['logo'], $data['remove_logo']);

        foreach ($data as $key => $value) {
            Setting::put($key, $value === null ? null : (string) $value);
        }

        return back()->with('status', 'Settings saved.');
    }
}
