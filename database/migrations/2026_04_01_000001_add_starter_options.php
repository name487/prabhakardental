<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the newer starter choices to a clinic that is already running. A new installation gets them from LibrarySeeder.
 */
return new class extends Migration
{
    private const OPTIONS = [
        'frequency' => ['Every 6 hours', 'SOS (only if needed)', 'Apply 3 times a day', 'Rinse twice a day'],
        'duration' => ['15 days'],
        'advice' => ['Do not eat or drink for 1 hour', 'Apply an ice pack on the cheek, 10 minutes at a time', 'Avoid hot food and drinks for 24 hours', 'Complete the full antibiotic course', 'Use a soft brush on the treated area', 'Call the clinic if bleeding does not stop in 1 hour'],
    ];

    private const DIAGNOSES = ['No Abnormality Detected', 'Post-treatment Review'];

    public function up(): void
    {
        if (DB::table('treatments')->doesntExist()) {
            return;
        }

        $dates = ['created_at' => now(), 'updated_at' => now()];
        foreach (self::OPTIONS as $group => $values) {
            $order = (int) DB::table('lookup_options')->where('group', $group)->max('sort_order');
            foreach ($values as $value) {
                DB::table('lookup_options')->insertOrIgnore(['group' => $group, 'value' => $value, 'sort_order' => $order += 10, 'is_active' => true, ...$dates]);
            }
        }
        foreach (self::DIAGNOSES as $name) {
            DB::table('diagnoses')->insertOrIgnore(['name' => $name, 'category' => 'General', 'is_active' => true, ...$dates]);
        }
    }

    /** The entries may be in use by now, so they stay. */
    public function down(): void {}
};
