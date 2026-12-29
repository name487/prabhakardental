<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('type', 15);
            $table->foreignId('treatment_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('patient_treatment_id')->nullable()->index();
            $table->string('complaint')->nullable();
            $table->string('status', 15)->index();
            $table->string('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['doctor_id', 'starts_at', 'ends_at']);
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->date('visit_date');
            $table->unsignedSmallInteger('token_number');
            $table->string('type', 15);
            $table->string('complaint')->nullable();
            $table->string('status', 20);
            $table->dateTime('checked_in_at');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['visit_date', 'token_number']);
            $table->index(['visit_date', 'status']);
        });

        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('oxygen_saturation')->nullable();
            $table->decimal('weight', 5, 1)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->index();
        });

        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->text('complaint')->nullable();
            $table->text('findings')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 15);
            $table->date('follow_up_date')->nullable();
            $table->string('follow_up_reason')->nullable();
            $table->dateTime('completed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('consultation_addenda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });

        Schema::create('patient_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('consultation_id')->constrained()->restrictOnDelete();
            $table->foreignId('diagnosis_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('tooth_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['patient_id', 'tooth_number']);
        });

        Schema::create('tooth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('tooth_number');
            $table->foreignId('tooth_condition_id')->constrained()->restrictOnDelete();
            $table->json('surfaces')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->index(['patient_id', 'tooth_number', 'id']);
        });

        Schema::create('patient_treatments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('treatment_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->date('treatment_date')->nullable()->index();
            $table->decimal('charges', 10, 2)->default(0);
            $table->string('status', 15)->index();
            $table->unsignedSmallInteger('sessions_planned')->default(1);
            $table->date('next_session_date')->nullable()->index();
            $table->date('follow_up_date')->nullable();
            $table->dateTime('completed_at')->nullable()->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('patient_treatment_teeth', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_treatment_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('tooth_number');
            $table->unique(['patient_treatment_id', 'tooth_number']);
        });

        Schema::create('treatment_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_treatment_id')->constrained()->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('session_number');
            $table->date('performed_on');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->unique(['patient_treatment_id', 'session_number']);
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->string('prescription_number', 40)->unique();
            $table->foreignId('consultation_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 15)->index();
            $table->text('diagnosis_text')->nullable();
            $table->text('clinical_advice')->nullable();
            $table->text('special_instructions')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('revision_reason')->nullable();
            $table->boolean('allergy_acknowledged')->default(false);
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['consultation_id', 'version']);
        });

        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->restrictOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('strength', 60)->nullable();
            $table->string('form', 40)->nullable();
            $table->string('dosage', 80)->nullable();
            $table->string('frequency', 80)->nullable();
            $table->string('duration', 80)->nullable();
            $table->string('food_timing', 20)->nullable();
            $table->string('instructions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('patient_treatment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('due_date')->index();
            $table->string('reason')->nullable();
            $table->string('status', 15)->index();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('contact_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('follow_up_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('message_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('channel', 20);
            $table->string('outcome', 40);
            $table->text('message')->nullable();
            $table->string('provider_message_id')->nullable()->index();
            $table->text('error')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_logs');
        Schema::dropIfExists('follow_ups');
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('treatment_sessions');
        Schema::dropIfExists('patient_treatment_teeth');
        Schema::dropIfExists('patient_treatments');
        Schema::dropIfExists('tooth_records');
        Schema::dropIfExists('patient_diagnoses');
        Schema::dropIfExists('consultation_addenda');
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('vital_signs');
        Schema::dropIfExists('visits');
        Schema::dropIfExists('appointments');
    }
};
