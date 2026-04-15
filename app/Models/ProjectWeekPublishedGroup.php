<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectWeekPublishedGroup extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_week_id',
        'project_assignment_id',
        'name',
        'created_by_user_id',
    ];

    /**
     * @return BelongsTo<ProjectWeek, $this>
     */
    public function projectWeek(): BelongsTo
    {
        return $this->belongsTo(ProjectWeek::class);
    }

    /**
     * @return BelongsTo<ProjectAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProjectAssignment::class, 'project_assignment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<ProjectWeekPublishedGroupMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectWeekPublishedGroupMember::class);
    }
}
