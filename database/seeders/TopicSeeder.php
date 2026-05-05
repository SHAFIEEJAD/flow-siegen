<?php

namespace Database\Seeders;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class TopicSeeder extends Seeder
{
    /**
     * Seed the default FLOW Siegen workshop topics.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        collect([
            '3D printing',
            'Arduino electronics',
            'Laser cutting',
            '3D scanning',
            'AI',
        ])->each(fn (string $title) => Topic::updateOrCreate([
            'title' => $title,
        ], [
            'description' => null,
            'created_by' => $creatorId,
        ]));
    }
}
