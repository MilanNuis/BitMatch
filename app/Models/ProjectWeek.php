<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'client_name',
    'start_date',
    'end_date',
    'attachments',
    'is_published',
    'published_at',
])]
class ProjectWeek extends Model
{
    /**
     * @return HasMany<ProjectAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    /**
     * @return HasMany<ProjectPreference, $this>
     */
    public function preferences(): HasMany
    {
        return $this->hasMany(ProjectPreference::class);
    }

    /**
     * @return HasOne<ProjectWeekGroupDraft, $this>
     */
    public function groupDraft(): HasOne
    {
        return $this->hasOne(ProjectWeekGroupDraft::class);
    }

    /**
     * @return HasMany<ProjectWeekPublishedGroup, $this>
     */
    public function publishedGroups(): HasMany
    {
        return $this->hasMany(ProjectWeekPublishedGroup::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }
}
