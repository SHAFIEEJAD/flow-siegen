<?php

namespace Database\Seeders;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class FacilitatorTopicSeeder extends Seeder
{
    /**
     * Seed topic expertise for demo facilitators.
     */
    public function run(): void
    {
        $assignments = [
            'user@flow-siegen.de' => [
                '3D printing' => 'intermediate',
                'Arduino electronics' => 'intermediate',
                'AI' => 'beginner',
            ],
            'anna.keller@flow-siegen.de' => [
                '3D printing' => 'advanced',
                '3D scanning' => 'intermediate',
                'Laser cutting' => 'beginner',
            ],
            'marco.schneider@flow-siegen.de' => [
                'Arduino electronics' => 'advanced',
                'Laser cutting' => 'intermediate',
                'AI' => 'intermediate',
            ],
            'lena.weber@flow-siegen.de' => [
                'AI' => 'advanced',
                '3D scanning' => 'advanced',
                '3D printing' => 'intermediate',
            ],
            'jonas.fischer@flow-siegen.de' => [
                'Laser cutting' => 'advanced',
                'Arduino electronics' => 'beginner',
                '3D printing' => 'intermediate',
            ],
        ];

        $topics = Topic::query()->get()->keyBy('title');

        collect($assignments)->each(function (array $topicLevels, string $email) use ($topics) {
            $facilitator = User::query()
                ->where('email', $email)
                ->where('type', User::TYPE_FACILITATOR)
                ->first();

            if (! $facilitator) {
                return;
            }

            $syncPayload = collect($topicLevels)
                ->mapWithKeys(fn (string $level, string $topicTitle) => [
                    $topics->get($topicTitle)?->id => ['experience_level' => $level],
                ])
                ->filter(fn ($pivot, $topicId) => filled($topicId))
                ->all();

            $facilitator->facilitatorTopics()->sync($syncPayload);
        });
    }
}
