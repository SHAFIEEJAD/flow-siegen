<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedbackQuestion extends Model
{
    protected $fillable = [
        'title',
        'description',
        'is_boolean',
        'is_range',
        'is_text',
        'range_max',
        'range_min',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_boolean' => 'boolean',
            'is_range' => 'boolean',
            'is_text' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_feedback_questions', 'fb_question_id', 'workshop_id')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function workshopFeedbackQuestions(): HasMany
    {
        return $this->hasMany(WorkshopFeedbackQuestion::class, 'fb_question_id');
    }

    public function dynamicAnswers(): HasMany
    {
        return $this->hasMany(FeedbackDynamicAnswer::class, 'fb_question_id');
    }
}
