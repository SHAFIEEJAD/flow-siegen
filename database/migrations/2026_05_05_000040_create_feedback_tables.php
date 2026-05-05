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
        Schema::create('participant_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_dynamic')->default(false);
            $table->unsignedTinyInteger('rating_overall')->nullable();
            $table->unsignedTinyInteger('rating_clarity')->nullable();
            $table->unsignedTinyInteger('rating_fun')->nullable();
            $table->unsignedTinyInteger('rating_pacing')->nullable();
            $table->unsignedTinyInteger('rating_difficulty')->nullable();
            $table->unsignedTinyInteger('rating_facilitator')->nullable();
            $table->text('written_feedback')->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_questions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_boolean')->default(false);
            $table->boolean('is_range')->default(false);
            $table->boolean('is_text')->default(false);
            $table->integer('range_max')->nullable();
            $table->integer('range_min')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('workshop_feedback_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fb_question_id')->constrained('feedback_questions')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['workshop_id', 'fb_question_id']);
        });

        Schema::create('feedback_dynamic_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_fb_id')->constrained('participant_feedback')->cascadeOnDelete();
            $table->foreignId('fb_question_id')->constrained('feedback_questions')->cascadeOnDelete();
            $table->boolean('is_boolean')->default(false);
            $table->boolean('is_range')->default(false);
            $table->boolean('is_text')->default(false);
            $table->boolean('answer_boolean')->nullable();
            $table->integer('answer_numeric')->nullable();
            $table->text('answer_text')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedback_dynamic_answers');
        Schema::dropIfExists('workshop_feedback_questions');
        Schema::dropIfExists('feedback_questions');
        Schema::dropIfExists('participant_feedback');
    }
};
