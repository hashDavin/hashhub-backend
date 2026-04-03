<?php

namespace App\Models;

use App\Enums\ProjectDetailType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ProjectDetail extends Model
{
    use HasUuids;

    protected $fillable = [
        'project_id',
        'type',
        'title',
        'username',
        'password',
        'url',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProjectDetailType::class,
            'password' => 'encrypted',
            'notes' => 'encrypted',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activitySubjects(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
