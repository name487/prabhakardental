<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category', 80)->nullable()->index();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('treatments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category', 80)->nullable()->index();
            $table->string('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('per_tooth')->default(true);
            $table->unsignedSmallInteger('default_sessions')->default(1);
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('color', 7)->default('#0f766e');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('strength', 60)->nullable();
            $table->string('form', 40)->nullable();
            $table->string('category', 80)->nullable()->index();
            $table->string('dosage', 80)->nullable();
            $table->string('frequency', 80)->nullable();
            $table->string('duration', 80)->nullable();
            $table->string('food_timing', 20)->nullable();
            $table->string('instructions')->nullable();
            $table->string('allergy_keywords')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['name', 'strength', 'form']);
        });

        Schema::create('medical_conditions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->index();
            $table->boolean('is_alert')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['name', 'type']);
        });

        Schema::create('tooth_conditions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('symbol', 4);
            $table->string('color', 7);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lookup_options', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40)->index();
            $table->string('value');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['group', 'value']);
        });

        Schema::create('prescription_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('clinical_advice')->nullable();
            $table->json('items');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('purpose', 30)->index();
            $table->text('body');
            $table->string('provider_template')->nullable();
            $table->string('language', 10)->default('en');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('prescription_templates');
        Schema::dropIfExists('lookup_options');
        Schema::dropIfExists('tooth_conditions');
        Schema::dropIfExists('medical_conditions');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('treatments');
        Schema::dropIfExists('diagnoses');
    }
};
