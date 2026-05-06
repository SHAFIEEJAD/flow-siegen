<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Badge extends Model
{
    protected $fillable = [
        'title',
        'description',
        'image_path',
        'is_workshop_badge',
        'points',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_workshop_badge' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'workshop_badge')
            ->withPivot(['id', 'guid'])
            ->withTimestamps();
    }
}
