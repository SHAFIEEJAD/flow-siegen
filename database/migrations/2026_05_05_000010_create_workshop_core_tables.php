<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->nullable();
            $table->text('address')->nullable();
            $table->string('location')->nullable();
            $table->string('contact_person_name')->nullable();
            $table->string('contact_person_email')->nullable();
            $table->string('contact_person_phone')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('workshops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('group_type_id')->nullable()->index();
            $table->foreignId('related_workshop_id')->nullable()->constrained('workshops')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('workshop_location')->nullable();
            $table->date('workshop_date')->nullable();
            $table->time('starting_time')->nullable();
            $table->time('ending_time')->nullable();
            $table->boolean('is_dynamic_feedback')->default(false);
            $table->unsignedInteger('expected_participants_count')->nullable();
            $table->unsignedInteger('actual_participants_count')->default(0);
            $table->unsignedInteger('received_feedback_count')->default(0);
            $table->string('indoor_or_outdoor')->nullable();
            $table->boolean('power_available')->default(false);
            $table->boolean('toilet_available')->default(false);
            $table->boolean('wifi_available')->default(false);
            $table->string('weather_condition')->nullable();
            $table->text('bus_parking_condition')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->boolean('email_confirmed')->default(false);
            $table->unsignedSmallInteger('age')->nullable();
            $table->string('occupation')->nullable();
            $table->string('highest_education')->nullable();
            $table->boolean('is_student')->default(false);
            $table->string('school_type')->nullable();
            $table->foreignId('source_workshop_id')->nullable()->constrained('workshops')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('workshop_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->string('attendance_status')->default('registered');
            $table->timestamps();

            $table->unique(['participant_id', 'workshop_id']);
        });

        Schema::create('workshop_facilitator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facilitator_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_in_workshop')->nullable();
            $table->text('facilitator_reflection')->nullable();
            $table->timestamps();

            $table->unique(['workshop_id', 'facilitator_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_facilitator');
        Schema::dropIfExists('workshop_participants');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('workshops');
        Schema::dropIfExists('organizations');
    }
};
