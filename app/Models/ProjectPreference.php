<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'project_week_id', 'project_assignment_id', 'rank'])]
class ProjectPreference extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
}
