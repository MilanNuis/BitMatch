<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'category'])]
class Skill extends Model
{
    /**
     * @return HasMany<UserSkill, $this>
     */
    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }
}
