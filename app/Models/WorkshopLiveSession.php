<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopLiveSession extends Model
{
    public const STATUS_WAITING = 'waiting';
    public const STATUS_QUIZ_ACTIVE = 'quiz_active';
    public const STATUS_QUIZ_ENDED = 'quiz_ended';

    protected $fillable = [
        'workshop_id',
        'active_quiz_id',
        'status',
        'is_feedback_open',
        'quiz_started_at',
        'quiz_ended_at',
        'feedback_opened_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_feedback_open' => 'boolean',
            'quiz_started_at' => 'datetime',
            'quiz_ended_at' => 'datetime',
            'feedback_opened_at' => 'datetime',
        ];
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function activeQuiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'active_quiz_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
