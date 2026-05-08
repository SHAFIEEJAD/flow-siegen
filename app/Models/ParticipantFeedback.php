<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParticipantFeedback extends Model
{
    protected $table = 'participant_feedback';

    protected $fillable = [
        'workshop_id',
        'participant_id',
        'is_dynamic',
        'rating_overall',
        'rating_clarity',
        'rating_fun',
        'rating_pacing',
        'rating_difficulty',
        'rating_facilitator',
        'written_feedback',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_dynamic' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function dynamicAnswers(): HasMany
    {
        return $this->hasMany(FeedbackDynamicAnswer::class, 'participant_fb_id');
    }
}
