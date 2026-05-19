<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemLog extends Model
{
    public const STATUS_STARTED = 'started';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CACHED = 'cached';

    protected $fillable = [
        'action',
        'status',
        'user_id',
        'source_type',
        'source_id',
        'request_json',
        'response_json',
        'error_message',
        'error_json',
        'metadata_json',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'request_json' => 'array',
            'response_json' => 'array',
            'error_json' => 'array',
            'metadata_json' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
