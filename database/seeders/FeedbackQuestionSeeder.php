<?php

namespace Database\Seeders;

use App\Models\FeedbackQuestion;
use App\Models\User;
use Illuminate\Database\Seeder;

class FeedbackQuestionSeeder extends Seeder
{
    /**
     * Seed starter dynamic feedback questions for FLOW Siegen workshops.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        collect([
            [
                'title' => 'Was the topic applicable to your field of work or study?',
                'description' => 'A quick yes/no signal for workshop relevance.',
                'is_boolean' => true,
            ],
            [
                'title' => 'Would you recommend this workshop to someone else?',
                'description' => 'A simple recommendation signal.',
                'is_boolean' => true,
            ],
            [
                'title' => 'How applicable was the topic to your field of work or study?',
                'description' => 'Rate the practical relevance of the workshop topic.',
                'is_range' => true,
                'range_min' => 1,
                'range_max' => 5,
            ],
            [
                'title' => 'How confident was the facilitator?',
                'description' => 'Rate how confident and prepared the facilitator appeared.',
                'is_range' => true,
                'range_min' => 1,
                'range_max' => 5,
            ],
            [
                'title' => 'What was the most useful thing you learned?',
                'description' => 'Collect a short qualitative learning reflection.',
                'is_text' => true,
            ],
            [
                'title' => 'What should we improve for the next workshop?',
                'description' => 'Collect concrete improvement ideas for future sessions.',
                'is_text' => true,
            ],
        ])->each(fn (array $question) => FeedbackQuestion::updateOrCreate([
            'title' => $question['title'],
        ], [
            'description' => $question['description'],
            'is_boolean' => (bool) ($question['is_boolean'] ?? false),
            'is_range' => (bool) ($question['is_range'] ?? false),
            'is_text' => (bool) ($question['is_text'] ?? false),
            'range_min' => $question['range_min'] ?? null,
            'range_max' => $question['range_max'] ?? null,
            'created_by' => $creatorId,
        ]));
    }
}
