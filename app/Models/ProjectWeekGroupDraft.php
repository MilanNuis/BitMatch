<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectWeekGroupDraft extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_week_id',
        'generated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProjectWeek, $this>
     */
    public function projectWeek(): BelongsTo
    {
        return $this->belongsTo(ProjectWeek::class);
    }

    /**
     * @return HasMany<ProjectWeekDraftGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(ProjectWeekDraftGroup::class);
    }
}
