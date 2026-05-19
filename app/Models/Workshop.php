<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workshop extends Model
{
    public const STATUS_CLOSED = 'closed';
    public const STATUS_OPEN = 'open';
    public const STATUS_ONGOING = 'ongoing';
    public const STATUS_FINISHED = 'finished';

    protected $fillable = [
        'organization_id',
        'group_type_id',
        'related_workshop_id',
        'status',
        'title',
        'description',
        'workshop_location',
        'latitude',
        'longitude',
        'workshop_date',
        'starting_time',
        'ending_time',
        'is_dynamic_feedback',
        'expected_participants_count',
        'actual_participants_count',
        'received_feedback_count',
        'indoor_or_outdoor',
        'power_available',
        'toilet_available',
        'wifi_available',
        'weather_condition',
        'bus_parking_condition',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'workshop_date' => 'date',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_dynamic_feedback' => 'boolean',
            'power_available' => 'boolean',
            'toilet_available' => 'boolean',
            'wifi_available' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function relatedWorkshop(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_workshop_id');
    }

    public function followUpWorkshops(): HasMany
    {
        return $this->hasMany(self::class, 'related_workshop_id');
    }

    public function workshopParticipants(): HasMany
    {
        return $this->hasMany(WorkshopParticipant::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'workshop_participants')
            ->withPivot(['id', 'attendance_status'])
            ->withTimestamps();
    }

    public function facilitators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workshop_facilitator', 'workshop_id', 'facilitator_id')
            ->withPivot(['id', 'role_in_workshop', 'facilitator_reflection'])
            ->withTimestamps();
    }

    public function workshopFacilitators(): HasMany
    {
        return $this->hasMany(WorkshopFacilitator::class);
    }

    public function curricula(): BelongsToMany
    {
        return $this->belongsToMany(Curriculum::class, 'workshop_curriculum')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'workshop_quiz')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function liveSession(): HasOne
    {
        return $this->hasOne(WorkshopLiveSession::class);
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'workshop_topic')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function workshopTopics(): HasMany
    {
        return $this->hasMany(WorkshopTopic::class);
    }

    public function workshopCurricula(): HasMany
    {
        return $this->hasMany(WorkshopCurriculum::class);
    }

    public function participantFeedback(): HasMany
    {
        return $this->hasMany(ParticipantFeedback::class);
    }

    public function llmAnalyses(): HasMany
    {
        return $this->hasMany(LlmAnalysis::class, 'source_id')
            ->where('source_type', 'workshop');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'workshop_equipment')
            ->withPivot(['id', 'issue_reported', 'notes', 'reported_by'])
            ->withTimestamps();
    }

    public function workshopEquipment(): HasMany
    {
        return $this->hasMany(WorkshopEquipment::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'workshop_badge')
            ->withPivot(['id', 'guid'])
            ->withTimestamps();
    }

    public function workshopBadges(): HasMany
    {
        return $this->hasMany(WorkshopBadge::class);
    }

    public function feedbackQuestions(): BelongsToMany
    {
        return $this->belongsToMany(FeedbackQuestion::class, 'workshop_feedback_questions', 'workshop_id', 'fb_question_id')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function workshopFeedbackQuestions(): HasMany
    {
        return $this->hasMany(WorkshopFeedbackQuestion::class);
    }

    public function hasSubmittedResults(): bool
    {
        return $this->quizAttempts()->whereNotNull('submitted_at')->exists()
            || $this->participantFeedback()->exists();
    }

    public function clearSavedSummary(): void
    {
        $this->llmAnalyses()->delete();
        $this->clearRelatedReportSummaries();
    }

    public function clearRelatedReportSummaries(): void
    {
        $this->clearFacilitatorSummaries();
        $this->clearTopicSummaries();
        $this->clearCurriculumSummaries();
    }

    public function clearFacilitatorSummaries(): void
    {
        $facilitatorIds = $this->facilitators()
            ->pluck('users.id');

        if ($facilitatorIds->isEmpty()) {
            return;
        }

        LlmAnalysis::query()
            ->where('source_type', 'facilitator')
            ->whereIn('source_id', $facilitatorIds)
            ->delete();
    }

    public function clearTopicSummaries(): void
    {
        $topicIds = $this->topics()
            ->pluck('topics.id');

        if ($topicIds->isEmpty()) {
            return;
        }

        LlmAnalysis::query()
            ->where('source_type', 'topic')
            ->whereIn('source_id', $topicIds)
            ->delete();
    }

    public function clearCurriculumSummaries(): void
    {
        $curriculumIds = $this->curricula()
            ->pluck('curricula.id');

        if ($curriculumIds->isEmpty()) {
            return;
        }

        LlmAnalysis::query()
            ->where('source_type', 'curriculum')
            ->whereIn('source_id', $curriculumIds)
            ->delete();
    }
}
