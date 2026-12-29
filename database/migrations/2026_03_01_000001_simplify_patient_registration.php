<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('mobile', 20)->nullable()->change();
        });
        Schema::table('medical_histories', function (Blueprint $table) {
            $table->text('sensitivity_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medical_histories', fn (Blueprint $table) => $table->dropColumn('sensitivity_notes'));
        DB::table('patients')->whereNull('mobile')->update(['mobile' => '']);
        Schema::table('patients', function (Blueprint $table) {
            $table->string('mobile', 20)->nullable(false)->change();
        });
    }
};
