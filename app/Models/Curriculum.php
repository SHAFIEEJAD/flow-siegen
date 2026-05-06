<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curriculum extends Model
{
    protected $fillable = [
        'title',
        'description',
        'target_age_min',
        'target_age_max',
        'material_type',
        'material_link',
        'file_path',
        'is_file_based',
        'difficulty_level',
        'estimated_duration',
        'is_pre_workshop',
        'is_post_workshop',
        'version',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pre_workshop' => 'boolean',
            'is_post_workshop' => 'boolean',
            'is_file_based' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'curriculum_topic')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function curriculumTopics(): HasMany
    {
        return $this->hasMany(CurriculumTopic::class);
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_curriculum')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function workshopCurricula(): HasMany
    {
        return $this->hasMany(WorkshopCurriculum::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }
}
