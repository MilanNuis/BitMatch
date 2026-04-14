<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ClassroomSeeder::class);
        $this->call(SkillSeeder::class);
        $this->call(ProjectWeekSeeder::class);

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@st.noorderpoort',
            'student_number' => 'S000001',
        ]);

        User::factory()->create([
            'name' => 'Docent User',
            'email' => 'docent@st.noorderpoort',
            'student_number' => 'D000001',
            'is_teacher' => true,
            'class_id' => null,
        ]);
    }
}
