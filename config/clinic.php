<?php

return [

    /*
     | First-run values for settings that administrators edit in the application
     | (Administration > Clinic settings). Saved values live in the settings table.
     */
    'defaults' => [
        'clinic_name' => env('APP_NAME', 'Dental Clinic'),
        'clinic_address' => '',
        'clinic_phone' => '',
        'clinic_email' => '',
        'clinic_logo' => null,
        'patient_prefix' => 'PDC',
        'invoice_prefix' => 'INV',
        'receipt_prefix' => 'RCT',
        'prescription_prefix' => 'RX',
        'new_consultation_fee' => '0',
        'follow_up_consultation_fee' => '0',
        'opening_time' => '10:00',
        'closing_time' => '20:00',
        'printed_hours' => '',
        'slot_minutes' => '30',
        'working_days' => '1,2,3,4,5,6',
        'session_timeout_minutes' => '15',
        'reception_can_print_prescriptions' => '0',
        'invoice_footer' => '',
        'consent_notice' => 'We collect your personal and health information only to provide dental care, manage appointments and billing, and meet legal record-keeping duties. It is available only to authorised clinic staff. You may ask to see, correct or receive a copy of your information, withdraw consent, or raise a grievance with the clinic at any time.',
        'privacy_contact' => '',
        'whatsapp_enabled' => '0',
        'whatsapp_phone_number_id' => '',
        'whatsapp_access_token' => null,
        'reminder_days_before' => '1',
        'backup_retention_days' => '30',
    ],

    /*
     | Drug families checked for allergies in addition to the keywords on each medicine, so that a medicine
     | added without keywords still raises a warning.
     */
    'allergy_families' => [
        ['allergy' => ['penicillin'], 'medicines' => ['penicillin', 'amoxicillin', 'amoxycillin', 'ampicillin', 'cloxacillin', 'clavulan', 'piperacillin']],
        ['allergy' => ['nsaid'], 'medicines' => ['nsaid', 'ibuprofen', 'diclofenac', 'aceclofenac', 'ketorolac', 'naproxen', 'aspirin', 'mefenamic', 'nimesulide', 'piroxicam', 'etoricoxib']],
        ['allergy' => ['local anaesthetic', 'local anesthetic'], 'medicines' => ['lignocaine', 'lidocaine', 'benzocaine', 'articaine', 'bupivacaine', 'mepivacaine', 'prilocaine']],
        ['allergy' => ['sulfa', 'sulpha', 'sulfonamide'], 'medicines' => ['sulfa', 'sulpha', 'cotrimoxazole', 'co-trimoxazole']],
        ['allergy' => ['metronidazole'], 'medicines' => ['metronidazole', 'tinidazole', 'ornidazole', 'secnidazole']],
    ],

    'secret_settings' => ['whatsapp_access_token'],

    'backup' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'path' => env('BACKUP_PATH', 'backups'),
    ],

    'whatsapp' => [
        'base_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v23.0'),
    ],

    // Send Strict-Transport-Security and redirect plain HTTP requests to HTTPS.
    'force_https' => (bool) env('FORCE_HTTPS', false),

    // Load balancer or reverse proxy addresses whose X-Forwarded-* headers are believed, comma separated.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
