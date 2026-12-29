<?php

namespace App\Services;

use App\Enums\ConsentPurpose;
use App\Models\Appointment;
use App\Models\ContactLog;
use App\Models\FollowUp;
use App\Models\MessageTemplate;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\User;
use App\Support\Mobile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public const PLACEHOLDERS = ['Patient Name', 'Clinic Name', 'Clinic Phone', 'Date', 'Time'];

    public function isConfigured(): bool
    {
        return Setting::bool('whatsapp_enabled') && Setting::get('whatsapp_phone_number_id') && Setting::get('whatsapp_access_token');
    }

    public function render(MessageTemplate $template, Patient $patient, FollowUp|Appointment $subject): string
    {
        $values = $this->values($patient, $subject);

        return preg_replace_callback('/\[([^\]]+)\]/', fn (array $match) => $values[$match[1]] ?? $match[0], $template->body);
    }

    /** Opens WhatsApp with the message typed in; a person presses send. Needs no API account. */
    public function chatLink(Patient $patient, string $message): string
    {
        return 'https://wa.me/'.Mobile::international($patient->mobile).'?text='.rawurlencode($message);
    }

    /**
     * Sends an approved template through the WhatsApp Business Cloud API. Template variables {{1}}, {{2}}...
     * are filled in the order the placeholders appear in the message body.
     */
    public function send(MessageTemplate $template, Patient $patient, FollowUp|Appointment $subject, ?User $user = null): ContactLog
    {
        $values = $this->values($patient, $subject);
        preg_match_all('/\[([^\]]+)\]/', $template->body, $matches);
        $parameters = array_map(fn (string $name) => ['type' => 'text', 'text' => $values[$name] ?? "[{$name}]"], $matches[1]);

        $log = new ContactLog([
            'patient_id' => $patient->id,
            'follow_up_id' => $subject instanceof FollowUp ? $subject->id : null,
            'appointment_id' => $subject instanceof Appointment ? $subject->id : null,
            'message_template_id' => $template->id,
            'channel' => 'whatsapp_api',
            'message' => $this->render($template, $patient, $subject),
            'user_id' => $user?->id,
            'outcome' => 'failed',
        ]);

        if (! $this->isConfigured() || ! $template->provider_template) {
            $log->error = 'WhatsApp API or template name is not configured.';
        } elseif (! $patient->mobile) {
            $log->error = 'No mobile number is recorded for this patient.';
        } elseif (! $patient->hasConsent(ConsentPurpose::Whatsapp)) {
            $log->error = 'The patient has not consented to WhatsApp messages.';
        } else {
            try {
                $response = Http::withToken((string) Setting::get('whatsapp_access_token'))->timeout(15)->acceptJson()
                    ->post(config('clinic.whatsapp.base_url').'/'.Setting::get('whatsapp_phone_number_id').'/messages', [
                        'messaging_product' => 'whatsapp',
                        'to' => Mobile::international($patient->mobile),
                        'type' => 'template',
                        'template' => [
                            'name' => $template->provider_template,
                            'language' => ['code' => $template->language],
                            'components' => $parameters ? [['type' => 'body', 'parameters' => $parameters]] : [],
                        ],
                    ]);
                if ($response->successful()) {
                    $log->outcome = 'sent';
                    $log->provider_message_id = $response->json('messages.0.id');
                } else {
                    $log->error = mb_substr((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 0, 500);
                }
            } catch (ConnectionException) {
                $log->error = 'WhatsApp could not be reached.';
            }
        }
        $log->save();

        return $log;
    }

    /** @return array<string, string> */
    private function values(Patient $patient, FollowUp|Appointment $subject): array
    {
        $appointment = $subject instanceof Appointment ? $subject : $subject->appointment;
        $date = $appointment?->starts_at ?? $subject->due_date;

        return [
            'Patient Name' => $patient->name,
            'Clinic Name' => (string) Setting::get('clinic_name'),
            'Clinic Phone' => (string) Setting::get('clinic_phone'),
            'Date' => $date->format('d M Y'),
            'Time' => $appointment?->starts_at->format('h:i A') ?? 'a time that suits you',
        ];
    }
}
