<?php

namespace Database\Seeders;

use App\Models\Treatment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Loads configurable libraries on a new installation only, so later edits survive. No users or patients are created. */
    public function run(): void
    {
        if (Treatment::query()->doesntExist()) {
            $this->call(LibrarySeeder::class);
        }
    }
}
