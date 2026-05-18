<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LlmAnalysis extends Model
{
    protected $fillable = [
        'source_type',
        'source_id',
        'model_name',
        'sentiment',
        'summary',
        'themes_json',
        'problems_json',
        'positive_points_json',
        'recommended_action',
        'result_json',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'themes_json' => 'array',
            'problems_json' => 'array',
            'positive_points_json' => 'array',
            'result_json' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
