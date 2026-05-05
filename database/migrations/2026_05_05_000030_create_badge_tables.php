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
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_workshop_badge')->default(false);
            $table->unsignedInteger('points')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('workshop_badge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->uuid('guid')->unique();
            $table->timestamps();

            $table->unique(['workshop_id', 'badge_id']);
        });

        Schema::create('participant_workshop_badge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workshop_badge_id')->constrained('workshop_badge')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['participant_id', 'workshop_badge_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participant_workshop_badge');
        Schema::dropIfExists('workshop_badge');
        Schema::dropIfExists('badges');
    }
};
