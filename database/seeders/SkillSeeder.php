<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $skills = [
            ['name' => 'PHP', 'category' => 'language'],
            ['name' => 'JavaScript', 'category' => 'language'],
            ['name' => 'TypeScript', 'category' => 'language'],
            ['name' => 'Python', 'category' => 'language'],
            ['name' => 'Dart', 'category' => 'language'],
            ['name' => 'Swift', 'category' => 'language'],
            ['name' => 'Kotlin', 'category' => 'language'],
            ['name' => 'Laravel', 'category' => 'framework'],
            ['name' => 'Next.js', 'category' => 'framework'],
            ['name' => 'React', 'category' => 'framework'],
            ['name' => 'Vue.js', 'category' => 'framework'],
            ['name' => 'Node.js', 'category' => 'framework'],
            ['name' => 'Flutter', 'category' => 'framework'],
            ['name' => 'Tailwind CSS', 'category' => 'tool'],
            ['name' => 'Docker', 'category' => 'tool'],
            ['name' => 'PostgreSQL', 'category' => 'tool'],
            ['name' => 'MongoDB', 'category' => 'tool'],
            ['name' => 'AWS', 'category' => 'tool'],
            ['name' => 'Git', 'category' => 'tool'],
            ['name' => 'Figma', 'category' => 'tool'],
        ];

        foreach ($skills as $skill) {
            Skill::query()->updateOrCreate(
                ['name' => $skill['name']],
                ['category' => $skill['category']],
            );
        }
    }
}
