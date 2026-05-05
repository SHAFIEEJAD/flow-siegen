<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopEquipment extends Model
{
    protected $table = 'workshop_equipment';

    protected $fillable = [
        'workshop_id',
        'equipment_id',
        'issue_reported',
        'notes',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_reported' => 'boolean',
        ];
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
