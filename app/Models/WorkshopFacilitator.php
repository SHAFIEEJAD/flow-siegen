<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopFacilitator extends Model
{
    protected $table = 'workshop_facilitator';

    protected $fillable = [
        'workshop_id',
        'facilitator_id',
        'role_in_workshop',
        'facilitator_reflection',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function facilitator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'facilitator_id');
    }
}
