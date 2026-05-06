<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    /**
     * Seed starter badges for the FLOW Siegen prototype.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        collect([
            [
                'title' => 'Participation Badge',
                'description' => 'Awarded for taking part in a FLOW Siegen workshop.',
                'points' => 10,
            ],
            [
                'title' => 'Leader Badge',
                'description' => 'Awarded for helping others and showing initiative during a workshop.',
                'points' => 25,
            ],
            [
                'title' => 'Creative Badge',
                'description' => 'Awarded for creative ideas, prototypes, or problem-solving.',
                'points' => 20,
            ],
        ])->each(fn (array $badge) => Badge::updateOrCreate([
            'title' => $badge['title'],
        ], [
            ...$badge,
            'image_path' => null,
            'is_workshop_badge' => true,
            'created_by' => $creatorId,
        ]));
    }
}
