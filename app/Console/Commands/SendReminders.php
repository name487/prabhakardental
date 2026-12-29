<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Enums\ConsentPurpose;
use App\Enums\FollowUpStatus;
use App\Models\Appointment;
use App\Models\ContactLog;
use App\Models\FollowUp;
use App\Models\MessageTemplate;
use App\Models\Setting;
use App\Services\WhatsAppService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('clinic:send-reminders')]
#[Description('Send WhatsApp reminders for coming appointments and follow-ups')]
class SendReminders extends Command
{
    public function handle(WhatsAppService $whatsApp): int
    {
        if (! $whatsApp->isConfigured()) {
            $this->info('WhatsApp sending is switched off.');

            return self::SUCCESS;
        }

        $day = today()->addDays(Setting::int('reminder_days_before'));
        $jobs = [
            ['appointment', 'appointment_id', Appointment::query()->with('patient')->where('status', AppointmentStatus::Booked)->whereDate('starts_at', $day)->get()],
            ['follow_up', 'follow_up_id', FollowUp::query()->with(['patient', 'appointment'])->where('status', FollowUpStatus::Pending)->whereDate('due_date', $day)->get()],
        ];
        $counts = ['sent' => 0, 'failed' => 0];

        foreach ($jobs as [$purpose, $column, $subjects]) {
            $template = MessageTemplate::query()->active()->where('purpose', $purpose)->whereNotNull('provider_template')->oldest('id')->first();
            if (! $template) {
                continue;
            }
            foreach ($subjects as $subject) {
                $alreadySent = ContactLog::query()->where($column, $subject->id)->where('channel', 'whatsapp_api')->where('outcome', 'sent')->whereDate('created_at', today())->exists();
                if ($alreadySent || ! $subject->patient->hasConsent(ConsentPurpose::Whatsapp)) {
                    continue;
                }
                $counts[$whatsApp->send($template, $subject->patient, $subject)->outcome]++;
            }
        }
        $this->info("Reminders sent: {$counts['sent']}, failed: {$counts['failed']}.");

        return self::SUCCESS;
    }
}
