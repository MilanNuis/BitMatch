<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectAssignment extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_week_id',
        'name',
        'description',
        'contact_person',
        'attachments',
        'max_students',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'max_students' => 'integer',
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
     * @return HasMany<ProjectPreference, $this>
     */
    public function preferences(): HasMany
    {
        return $this->hasMany(ProjectPreference::class);
    }
}
