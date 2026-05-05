<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const TYPE_SUPER_ADMIN = 'super_admin';
    public const TYPE_FACILITATOR = 'facilitator';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'type',
        'joining_date',
        'topics',
        'languages',
        'experience_level',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'joining_date' => 'date',
            'topics' => 'array',
            'languages' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->type === self::TYPE_SUPER_ADMIN;
    }

    public function isFacilitator(): bool
    {
        return $this->type === self::TYPE_FACILITATOR;
    }

    public function canManageFacilitators(): bool
    {
        return $this->isSuperAdmin();
    }

    public function organizationsCreated(): HasMany
    {
        return $this->hasMany(Organization::class, 'created_by');
    }

    public function workshopsCreated(): HasMany
    {
        return $this->hasMany(Workshop::class, 'created_by');
    }

    public function facilitatedWorkshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_facilitator', 'facilitator_id', 'workshop_id')
            ->withPivot(['id', 'role_in_workshop', 'facilitator_reflection'])
            ->withTimestamps();
    }

    public function workshopFacilitators(): HasMany
    {
        return $this->hasMany(WorkshopFacilitator::class, 'facilitator_id');
    }

    public function topicsCreated(): HasMany
    {
        return $this->hasMany(Topic::class, 'created_by');
    }

    public function facilitatorTopics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'facilitator_topic', 'facilitator_id', 'topic_id')
            ->withPivot(['id', 'experience_level'])
            ->withTimestamps();
    }

    public function facilitatorTopicAssignments(): HasMany
    {
        return $this->hasMany(FacilitatorTopic::class, 'facilitator_id');
    }

    public function curriculaCreated(): HasMany
    {
        return $this->hasMany(Curriculum::class, 'created_by');
    }

    public function badgesCreated(): HasMany
    {
        return $this->hasMany(Badge::class, 'created_by');
    }

    public function feedbackQuestionsCreated(): HasMany
    {
        return $this->hasMany(FeedbackQuestion::class, 'created_by');
    }

    public function quizzesCreated(): HasMany
    {
        return $this->hasMany(Quiz::class, 'created_by');
    }

    public function reportedWorkshopEquipment(): HasMany
    {
        return $this->hasMany(WorkshopEquipment::class, 'reported_by');
    }
}
