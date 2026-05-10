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

        collect([
            [
                'email' => 'anna.keller@flow-siegen.de',
                'first_name' => 'Anna',
                'last_name' => 'Keller',
            ],
            [
                'email' => 'marco.schneider@flow-siegen.de',
                'first_name' => 'Marco',
                'last_name' => 'Schneider',
            ],
            [
                'email' => 'lena.weber@flow-siegen.de',
                'first_name' => 'Lena',
                'last_name' => 'Weber',
            ],
            [
                'email' => 'jonas.fischer@flow-siegen.de',
                'first_name' => 'Jonas',
                'last_name' => 'Fischer',
            ],
        ])->each(fn (array $facilitator) => User::updateOrCreate([
            'email' => $facilitator['email'],
        ], [
            'name' => "{$facilitator['first_name']} {$facilitator['last_name']}",
            'first_name' => $facilitator['first_name'],
            'last_name' => $facilitator['last_name'],
            'password' => 'FlowUser-123',
            'type' => User::TYPE_FACILITATOR,
            'is_active' => true,
            'email_verified_at' => now(),
        ]));

        $this->call(TopicSeeder::class);
        $this->call(FacilitatorTopicSeeder::class);
        $this->call(CurriculumSeeder::class);
        $this->call(OrganizationSeeder::class);
        $this->call(EquipmentSeeder::class);
        $this->call(BadgeSeeder::class);
        $this->call(FeedbackQuestionSeeder::class);
        $this->call(QuizSeeder::class);
        $this->call(WorkshopSeeder::class);
        $this->call(ParticipantSubmissionSeeder::class);
    }
}
