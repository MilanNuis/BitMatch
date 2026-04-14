<?php

namespace Database\Seeders;

use App\Models\ProjectAssignment;
use App\Models\ProjectWeek;
use Illuminate\Database\Seeder;

class ProjectWeekSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $projectWeek = ProjectWeek::query()->updateOrCreate(
            ['name' => 'Projectweek 1 - BitMatch Testweek'],
            [
                'description' => 'Werk met je team aan een matchmaking platform voor studenten en opdrachtgevers.',
                'client_name' => 'Noorderpoort Innovatielab',
                'start_date' => '2026-05-11',
                'end_date' => '2026-05-15',
                'attachments' => [
                    [
                        'name' => 'Projectbriefing.pdf',
                        'url' => 'https://example.com/files/projectbriefing.pdf',
                    ],
                    [
                        'name' => 'Design-assets.zip',
                        'url' => 'https://example.com/files/design-assets.zip',
                    ],
                ],
                'is_published' => true,
                'published_at' => now(),
            ],
        );

        $assignments = [
            [
                'name' => 'Chat App voor TechFlow B.V.',
                'description' => 'Bouw een realtime chat applicatie met groepsgesprekken, bestandsdeling en leesbevestigingen.',
                'contact_person' => 'TechFlow B.V. - J. Bakker',
                'attachments' => [
                    [
                        'name' => 'briefing-chatapp.pdf',
                        'url' => 'https://example.com/files/briefing-chatapp.pdf',
                    ],
                    [
                        'name' => 'wireframes-chat.fig',
                        'url' => 'https://example.com/files/wireframes-chat.fig',
                    ],
                    [
                        'name' => 'api-documentatie.pdf',
                        'url' => 'https://example.com/files/api-documentatie.pdf',
                    ],
                ],
                'max_students' => 6,
            ],
            [
                'name' => 'Notificatie Dashboard voor MedAlert',
                'description' => 'Ontwikkel een dashboard dat realtime meldingen toont voor medische apparatuur.',
                'contact_person' => 'MedAlert - M. de Vries',
                'attachments' => [
                    [
                        'name' => 'requirements-medalert.pdf',
                        'url' => 'https://example.com/files/requirements-medalert.pdf',
                    ],
                    [
                        'name' => 'design-mockups.zip',
                        'url' => 'https://example.com/files/design-mockups.zip',
                    ],
                ],
                'max_students' => 6,
            ],
            [
                'name' => 'Social Feed voor StudentHub',
                'description' => 'Bouw een social feed met posts, comments, likes en notificaties.',
                'contact_person' => 'StudentHub - S. Kramer',
                'attachments' => [
                    [
                        'name' => 'product-brief-studenthub.pdf',
                        'url' => 'https://example.com/files/product-brief-studenthub.pdf',
                    ],
                ],
                'max_students' => 6,
            ],
        ];

        foreach ($assignments as $assignment) {
            ProjectAssignment::query()->updateOrCreate(
                [
                    'project_week_id' => $projectWeek->id,
                    'name' => $assignment['name'],
                ],
                [
                    'description' => $assignment['description'],
                    'contact_person' => $assignment['contact_person'],
                    'attachments' => $assignment['attachments'],
                    'max_students' => $assignment['max_students'],
                ],
            );
        }
    }
}
