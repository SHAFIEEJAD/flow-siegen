<?php

namespace Database\Seeders;

use App\Models\Curriculum;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class CurriculumSeeder extends Seeder
{
    /**
     * Seed starter curricula for FLOW Siegen workshops.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        collect($this->curricula())->each(function (array $data) use ($creatorId) {
            $topicTitles = $data['topics'];
            unset($data['topics']);

            $curriculum = Curriculum::updateOrCreate([
                'title' => $data['title'],
                'version' => $data['version'],
            ], [
                ...$data,
                'created_by' => $creatorId,
            ]);

            $topicIds = Topic::query()
                ->whereIn('title', $topicTitles)
                ->pluck('id')
                ->all();

            $curriculum->topics()->sync($topicIds);
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function curricula(): array
    {
        return [
            [
                'title' => '3D Printing Basics',
                'description' => 'Introductory material about slicing, filament, bed adhesion, and safe printer use.',
                'target_age_min' => 12,
                'target_age_max' => 18,
                'material_type' => 'Workshop handout',
                'material_link' => 'https://flow-siegen.de/curricula/3d-printing-basics',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'beginner',
                'estimated_duration' => 60,
                'is_pre_workshop' => true,
                'is_post_workshop' => false,
                'version' => '1.0',
                'topics' => ['3D printing'],
            ],
            [
                'title' => 'Arduino Electronics Starter',
                'description' => 'Starter material for circuits, sensors, LEDs, and microcontroller safety.',
                'target_age_min' => 13,
                'target_age_max' => 20,
                'material_type' => 'Slide deck',
                'material_link' => 'https://flow-siegen.de/curricula/arduino-electronics-starter',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'beginner',
                'estimated_duration' => 75,
                'is_pre_workshop' => true,
                'is_post_workshop' => false,
                'version' => '1.0',
                'topics' => ['Arduino electronics'],
            ],
            [
                'title' => 'AI Concepts and Reflection',
                'description' => 'Post-workshop reflection material about AI use, limitations, and responsible prototyping.',
                'target_age_min' => 15,
                'target_age_max' => 99,
                'material_type' => 'Reflection worksheet',
                'material_link' => 'https://flow-siegen.de/curricula/ai-concepts-reflection',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'intermediate',
                'estimated_duration' => 45,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['AI'],
            ],
            [
                'title' => 'Laser Cutting Safety Essentials',
                'description' => 'Safety-first preparation for machine handling, material selection, and ventilation checks.',
                'target_age_min' => 14,
                'target_age_max' => 99,
                'material_type' => 'Safety checklist',
                'material_link' => 'https://flow-siegen.de/curricula/laser-cutting-safety-essentials',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'beginner',
                'estimated_duration' => 30,
                'is_pre_workshop' => true,
                'is_post_workshop' => false,
                'version' => '1.0',
                'topics' => ['Laser cutting'],
            ],
            [
                'title' => 'Laser Cutting Design Workflow',
                'description' => 'From vector preparation to kerf compensation and production-ready cutting files.',
                'target_age_min' => 15,
                'target_age_max' => 99,
                'material_type' => 'Slide deck',
                'material_link' => 'https://flow-siegen.de/curricula/laser-cutting-design-workflow',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'intermediate',
                'estimated_duration' => 70,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['Laser cutting'],
            ],
            [
                'title' => '3D Scanning Fundamentals',
                'description' => 'Basic capture techniques, scan quality checks, and exporting clean meshes.',
                'target_age_min' => 13,
                'target_age_max' => 99,
                'material_type' => 'Workshop handout',
                'material_link' => 'https://flow-siegen.de/curricula/3d-scanning-fundamentals',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'beginner',
                'estimated_duration' => 50,
                'is_pre_workshop' => true,
                'is_post_workshop' => false,
                'version' => '1.0',
                'topics' => ['3D scanning'],
            ],
            [
                'title' => '3D Scan Cleanup and Repair',
                'description' => 'Editing noisy scans, repairing mesh gaps, and preparing models for fabrication.',
                'target_age_min' => 15,
                'target_age_max' => 99,
                'material_type' => 'Lab worksheet',
                'material_link' => 'https://flow-siegen.de/curricula/3d-scan-cleanup-and-repair',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'advanced',
                'estimated_duration' => 80,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['3D scanning', '3D printing'],
            ],
            [
                'title' => 'AI Prompting for Beginners',
                'description' => 'Practical prompt patterns for ideation, summarization, and responsible AI-assisted learning.',
                'target_age_min' => 13,
                'target_age_max' => 99,
                'material_type' => 'Prompt workbook',
                'material_link' => 'https://flow-siegen.de/curricula/ai-prompting-for-beginners',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'beginner',
                'estimated_duration' => 40,
                'is_pre_workshop' => true,
                'is_post_workshop' => false,
                'version' => '1.0',
                'topics' => ['AI'],
            ],
            [
                'title' => 'AI Ethics and Bias Check',
                'description' => 'Case-based reflection on fairness, transparency, and bias awareness in AI outputs.',
                'target_age_min' => 15,
                'target_age_max' => 99,
                'material_type' => 'Case study guide',
                'material_link' => 'https://flow-siegen.de/curricula/ai-ethics-and-bias-check',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'intermediate',
                'estimated_duration' => 55,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['AI'],
            ],
            [
                'title' => 'Arduino Sensors and Data Logging',
                'description' => 'Build sensor circuits and record readings for simple analysis in workshop projects.',
                'target_age_min' => 14,
                'target_age_max' => 99,
                'material_type' => 'Project sheet',
                'material_link' => 'https://flow-siegen.de/curricula/arduino-sensors-data-logging',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'intermediate',
                'estimated_duration' => 90,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['Arduino electronics'],
            ],
            [
                'title' => 'Arduino Debugging Clinic',
                'description' => 'Troubleshoot power, wiring, and code issues through a structured debugging routine.',
                'target_age_min' => 14,
                'target_age_max' => 99,
                'material_type' => 'Troubleshooting card set',
                'material_link' => 'https://flow-siegen.de/curricula/arduino-debugging-clinic',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'advanced',
                'estimated_duration' => 65,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['Arduino electronics'],
            ],
            [
                'title' => '3D Printing Sustainable Materials',
                'description' => 'Material choices, waste reduction strategies, and recycling-aware print planning.',
                'target_age_min' => 13,
                'target_age_max' => 99,
                'material_type' => 'Reference booklet',
                'material_link' => 'https://flow-siegen.de/curricula/3d-printing-sustainable-materials',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'intermediate',
                'estimated_duration' => 45,
                'is_pre_workshop' => true,
                'is_post_workshop' => false,
                'version' => '1.0',
                'topics' => ['3D printing'],
            ],
            [
                'title' => 'Digital Fabrication Capstone Sprint',
                'description' => 'Cross-topic mini sprint combining ideation, prototyping, and reflection in one format.',
                'target_age_min' => 16,
                'target_age_max' => 99,
                'material_type' => 'Capstone playbook',
                'material_link' => 'https://flow-siegen.de/curricula/digital-fabrication-capstone-sprint',
                'file_path' => null,
                'is_file_based' => false,
                'difficulty_level' => 'advanced',
                'estimated_duration' => 120,
                'is_pre_workshop' => false,
                'is_post_workshop' => true,
                'version' => '1.0',
                'topics' => ['3D printing', 'Laser cutting', 'Arduino electronics', '3D scanning', 'AI'],
            ],
        ];
    }
}
