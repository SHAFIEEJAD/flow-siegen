<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantWorkshopBadge extends Model
{
    protected $table = 'participant_workshop_badge';

    protected $fillable = [
        'participant_id',
        'workshop_badge_id',
    ];

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function workshopBadge(): BelongsTo
    {
        return $this->belongsTo(WorkshopBadge::class);
    }
}
