<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkshopBadge extends Model
{
    protected $table = 'workshop_badge';

    protected $fillable = [
        'workshop_id',
        'badge_id',
        'guid',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function participantWorkshopBadges(): HasMany
    {
        return $this->hasMany(ParticipantWorkshopBadge::class);
    }
}
