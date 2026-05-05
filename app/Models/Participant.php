<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Participant extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'email',
        'password',
        'email_confirmed',
        'age',
        'occupation',
        'highest_education',
        'is_student',
        'school_type',
        'source_workshop_id',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_confirmed' => 'boolean',
            'is_student' => 'boolean',
        ];
    }

    public function hasAccount(): bool
    {
        return filled($this->password);
    }

    public function isGuest(): bool
    {
        return ! $this->hasAccount();
    }

    public function sourceWorkshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'source_workshop_id');
    }

    public function workshopParticipants(): HasMany
    {
        return $this->hasMany(WorkshopParticipant::class);
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_participants')
            ->withPivot(['id', 'attendance_status'])
            ->withTimestamps();
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(ParticipantFeedback::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function participantAnswers(): HasManyThrough
    {
        return $this->hasManyThrough(ParticipantAnswer::class, QuizAttempt::class, 'participant_id', 'attempt_id');
    }

    public function workshopBadges(): BelongsToMany
    {
        return $this->belongsToMany(WorkshopBadge::class, 'participant_workshop_badge')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function participantWorkshopBadges(): HasMany
    {
        return $this->hasMany(ParticipantWorkshopBadge::class);
    }
}
