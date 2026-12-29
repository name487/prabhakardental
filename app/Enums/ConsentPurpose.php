<?php

namespace App\Enums;

enum ConsentPurpose: string
{
    case DataProcessing = 'data_processing';
    case Treatment = 'treatment';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::DataProcessing => 'Processing of personal & health data',
            self::Treatment => 'Dental examination & treatment',
            self::Whatsapp => 'WhatsApp / phone reminders',
        };
    }
}
