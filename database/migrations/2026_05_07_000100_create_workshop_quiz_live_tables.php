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
        Schema::create('workshop_quiz', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['workshop_id', 'quiz_id']);
        });

        Schema::create('workshop_live_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('active_quiz_id')->nullable()->constrained('quizzes')->nullOnDelete();
            $table->string('status')->default('waiting');
            $table->boolean('is_feedback_open')->default(false);
            $table->timestamp('quiz_started_at')->nullable();
            $table->timestamp('quiz_ended_at')->nullable();
            $table->timestamp('feedback_opened_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_live_sessions');
        Schema::dropIfExists('workshop_quiz');
    }
};
