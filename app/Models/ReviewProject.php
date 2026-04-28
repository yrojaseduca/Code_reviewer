<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReviewProject extends Model
{
    protected $fillable = [
        'key',
        'name',
        'stack',
        'framework',
        'provider',
        'repository',
        'ignore_patterns',
        'rules',
        'checks',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'ignore_patterns' => 'array',
            'rules' => 'array',
            'checks' => 'array',
            'metadata' => 'array',
        ];
    }

    public function runs(): HasMany
    {
        return $this->hasMany(ReviewRun::class);
    }
}
