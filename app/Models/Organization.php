<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'type',
        'address',
        'location',
        'contact_person_name',
        'contact_person_email',
        'contact_person_phone',
        'phone',
        'email',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workshops(): HasMany
    {
        return $this->hasMany(Workshop::class);
    }
}
