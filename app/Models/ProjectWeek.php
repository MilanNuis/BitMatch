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
    'grouping_mode',
    'self_group_max_students',
])]
class ProjectWeek extends Model
{
    public const GROUPING_MODE_TEACHER_MANAGED = 'teacher_managed';
    public const GROUPING_MODE_STUDENT_SELF_SERVICE = 'student_self_service';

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
            'self_group_max_students' => 'integer',
        ];
    }
}
