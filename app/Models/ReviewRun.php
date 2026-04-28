<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewRun extends Model
{
    protected $fillable = [
        'review_project_id',
        'merge_request_id',
        'commit_sha',
        'title',
        'status',
        'payload',
        'findings',
        'ignored_paths',
        'finding_count',
        'summary',
        'rules_applied',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'findings' => 'array',
            'ignored_paths' => 'array',
            'rules_applied' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ReviewProject::class, 'review_project_id');
    }
}
