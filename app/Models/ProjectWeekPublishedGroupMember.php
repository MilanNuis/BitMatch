<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectWeekPublishedGroupMember extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_week_published_group_id',
        'user_id',
    ];

    /**
     * @return BelongsTo<ProjectWeekPublishedGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ProjectWeekPublishedGroup::class, 'project_week_published_group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
