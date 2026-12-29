<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Hands out gap-free, unique numbers. The counter row is locked until the caller's transaction commits.
 */
class SequenceService
{
    public function next(string $name): int
    {
        return DB::transaction(function () use ($name): int {
            DB::table('sequences')->insertOrIgnore(['name' => $name, 'value' => 0]);
            $value = (int) DB::table('sequences')->where('name', $name)->lockForUpdate()->value('value') + 1;
            DB::table('sequences')->where('name', $name)->update(['value' => $value]);

            return $value;
        });
    }

    public function patientCode(): string
    {
        return sprintf('%s-%05d', Setting::get('patient_prefix'), $this->next('patient'));
    }

    public function prescriptionNumber(): string
    {
        return $this->yearly('prescription');
    }

    public function invoiceNumber(): string
    {
        return $this->yearly('invoice');
    }

    public function receiptNumber(): string
    {
        return $this->yearly('receipt');
    }

    /** Numbering restarts each Indian financial year (1 April). */
    private function yearly(string $kind): string
    {
        $year = self::financialYear(now());

        return sprintf('%s/%s/%05d', Setting::get("{$kind}_prefix"), $year, $this->next("{$kind}:{$year}"));
    }

    public static function financialYear(Carbon $date): string
    {
        $start = $date->month >= 4 ? $date->year : $date->year - 1;

        return $start.'-'.substr((string) ($start + 1), -2);
    }
}
