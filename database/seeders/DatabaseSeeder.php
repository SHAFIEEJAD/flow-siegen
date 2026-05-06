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
        User::updateOrCreate([
            'email' => 'superadmin@flow-siegen.de',
        ], [
            'name' => 'FLOW Super Admin',
            'first_name' => 'FLOW',
            'last_name' => 'Super Admin',
            'password' => 'FlowSuper-123',
            'type' => User::TYPE_SUPER_ADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        User::updateOrCreate([
            'email' => 'user@flow-siegen.de',
        ], [
            'name' => 'FLOW Facilitator',
            'first_name' => 'FLOW',
            'last_name' => 'Facilitator',
            'password' => 'FlowUser-123',
            'type' => User::TYPE_FACILITATOR,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->call(TopicSeeder::class);
        $this->call(OrganizationSeeder::class);
        $this->call(EquipmentSeeder::class);
        $this->call(BadgeSeeder::class);
        $this->call(FeedbackQuestionSeeder::class);
    }
}
