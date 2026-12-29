<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vital_signs', function (Blueprint $table) {
            $table->unsignedSmallInteger('blood_sugar')->nullable();
            $table->decimal('height', 5, 1)->nullable();
        });
        Schema::table('medical_histories', function (Blueprint $table) {
            $table->text('sensitivities')->nullable();
            $table->text('allergy_notes')->nullable();
        });
        Schema::table('consultations', function (Blueprint $table) {
            $table->text('treatment_plan')->nullable();
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->text('allergy_text')->nullable();
            $table->text('treatment_text')->nullable();
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('treatment_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('treatment_id'));
        Schema::table('prescriptions', fn (Blueprint $table) => $table->dropColumn(['allergy_text', 'treatment_text']));
        Schema::table('consultations', fn (Blueprint $table) => $table->dropColumn('treatment_plan'));
        Schema::table('medical_histories', fn (Blueprint $table) => $table->dropColumn(['sensitivities', 'allergy_notes']));
        Schema::table('vital_signs', fn (Blueprint $table) => $table->dropColumn(['blood_sugar', 'height']));
    }
};
