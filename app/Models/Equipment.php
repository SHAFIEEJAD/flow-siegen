<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $fillable = [
        'name',
        'type',
        'model',
        'status',
        'location',
        'last_maintenance_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'last_maintenance_date' => 'date',
        ];
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_equipment')
            ->withPivot(['id', 'issue_reported', 'notes', 'reported_by'])
            ->withTimestamps();
    }

    public function workshopEquipment(): HasMany
    {
        return $this->hasMany(WorkshopEquipment::class);
    }
}
