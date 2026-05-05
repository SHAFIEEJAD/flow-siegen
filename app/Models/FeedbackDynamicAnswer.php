<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackDynamicAnswer extends Model
{
    protected $fillable = [
        'participant_fb_id',
        'fb_question_id',
        'is_boolean',
        'is_range',
        'is_text',
        'answer_boolean',
        'answer_numeric',
        'answer_text',
    ];

    protected function casts(): array
    {
        return [
            'is_boolean' => 'boolean',
            'is_range' => 'boolean',
            'is_text' => 'boolean',
            'answer_boolean' => 'boolean',
        ];
    }

    public function participantFeedback(): BelongsTo
    {
        return $this->belongsTo(ParticipantFeedback::class, 'participant_fb_id');
    }

    public function feedbackQuestion(): BelongsTo
    {
        return $this->belongsTo(FeedbackQuestion::class, 'fb_question_id');
    }
}
