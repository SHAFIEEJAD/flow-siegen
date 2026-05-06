<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    protected $fillable = [
        'title',
        'description',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function curricula(): BelongsToMany
    {
        return $this->belongsToMany(Curriculum::class, 'curriculum_topic')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function curriculumTopics(): HasMany
    {
        return $this->hasMany(CurriculumTopic::class);
    }

    public function facilitators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'facilitator_topic', 'topic_id', 'facilitator_id')
            ->withPivot(['id', 'experience_level'])
            ->withTimestamps();
    }

    public function facilitatorTopicAssignments(): HasMany
    {
        return $this->hasMany(FacilitatorTopic::class);
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_topic')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function workshopTopics(): HasMany
    {
        return $this->hasMany(WorkshopTopic::class);
    }
}
