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
        Schema::create('curricula', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('target_age_min')->nullable();
            $table->unsignedSmallInteger('target_age_max')->nullable();
            $table->string('material_type')->nullable();
            $table->string('material_link')->nullable();
            $table->string('difficulty_level')->nullable();
            $table->unsignedInteger('estimated_duration')->nullable();
            $table->boolean('is_pre_workshop')->default(false);
            $table->boolean('is_post_workshop')->default(false);
            $table->string('version')->default('1.0');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('facilitator_topic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facilitator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->string('experience_level')->nullable();
            $table->timestamps();

            $table->unique(['facilitator_id', 'topic_id']);
        });

        Schema::create('curriculum_topic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curricula')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['curriculum_id', 'topic_id']);
        });

        Schema::create('workshop_curriculum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_id')->constrained('curricula')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['workshop_id', 'curriculum_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_curriculum');
        Schema::dropIfExists('curriculum_topic');
        Schema::dropIfExists('facilitator_topic');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('curricula');
    }
};
