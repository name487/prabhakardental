<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('patient_code', 30)->unique();
            $table->string('name')->index();
            $table->string('mobile', 20)->index();
            $table->date('date_of_birth');
            $table->boolean('dob_is_estimated')->default(false);
            $table->string('gender', 10);
            $table->date('registered_on')->index();
            $table->text('address')->nullable();
            $table->text('email')->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->text('emergency_contact_name')->nullable();
            $table->text('emergency_contact_phone')->nullable();
            $table->text('guardian_name')->nullable();
            $table->text('guardian_relation')->nullable();
            $table->text('guardian_phone')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('medical_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->text('other_conditions')->nullable();
            $table->text('other_allergies')->nullable();
            $table->text('current_medicines')->nullable();
            $table->text('previous_medical_history')->nullable();
            $table->text('previous_dental_history')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->index();
        });

        Schema::create('medical_condition_medical_history', function (Blueprint $table) {
            $table->foreignId('medical_history_id')->constrained()->restrictOnDelete();
            $table->foreignId('medical_condition_id')->constrained()->restrictOnDelete();
            $table->primary(['medical_history_id', 'medical_condition_id'], 'history_condition_primary');
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->string('purpose', 30);
            $table->boolean('granted');
            $table->text('given_by');
            $table->string('relationship', 40)->default('Self');
            $table->string('method', 20);
            $table->text('notice_text')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->index(['patient_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
        Schema::dropIfExists('medical_condition_medical_history');
        Schema::dropIfExists('medical_histories');
        Schema::dropIfExists('patients');
    }
};
