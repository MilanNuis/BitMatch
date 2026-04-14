<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectWeekDraftGroup extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_week_group_draft_id',
        'project_assignment_id',
        'name',
    ];

    /**
     * @return BelongsTo<ProjectWeekGroupDraft, $this>
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(ProjectWeekGroupDraft::class, 'project_week_group_draft_id');
    }

    /**
     * @return BelongsTo<ProjectAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProjectAssignment::class, 'project_assignment_id');
    }

    /**
     * @return HasMany<ProjectWeekDraftGroupMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectWeekDraftGroupMember::class);
    }
}
