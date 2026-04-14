<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectWeekDraftGroupMember extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_week_draft_group_id',
        'user_id',
    ];

    /**
     * @return BelongsTo<ProjectWeekDraftGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ProjectWeekDraftGroup::class, 'project_week_draft_group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
