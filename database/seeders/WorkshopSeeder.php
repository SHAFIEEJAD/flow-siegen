<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\Curriculum;
use App\Models\Equipment;
use App\Models\FeedbackQuestion;
use App\Models\Organization;
use App\Models\Quiz;
use App\Models\Topic;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopBadge;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class WorkshopSeeder extends Seeder
{
    /**
     * Seed coherent workshop demo data across organizations, facilitators, topics, curricula, and quizzes.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        $organizations = Organization::query()->get()->keyBy('name');
        $facilitators = User::query()->where('type', User::TYPE_FACILITATOR)->get()->keyBy('email');
        $topics = Topic::query()->get()->keyBy('title');
        $curricula = Curriculum::query()->get()->keyBy('title');
        $quizzes = Quiz::query()->get()->keyBy('title');
        $equipment = Equipment::query()->get();
        $badges = Badge::query()->where('is_workshop_badge', true)->get();
        $feedbackQuestions = FeedbackQuestion::query()->get();

        collect($this->workshops())->each(function (array $data, int $index) use (
            $creatorId,
            $organizations,
            $facilitators,
            $topics,
            $curricula,
            $quizzes,
            $equipment,
            $badges,
            $feedbackQuestions
        ) {
            $relationData = collect($data)->only([
                'facilitators',
                'topics',
                'curricula',
                'quizzes',
                'equipment_types',
                'badge_count',
                'feedback_count',
            ])->all();

            $workshopData = collect($data)->except(array_keys($relationData))->all();
            $organization = $organizations->get($workshopData['organization']);
            unset($workshopData['organization']);

            if (! $organization) {
                return;
            }

            $workshop = Workshop::updateOrCreate([
                'title' => $workshopData['title'],
            ], [
                ...$workshopData,
                'organization_id' => $organization->id,
                'created_by' => $creatorId,
            ]);

            $workshop->facilitators()->sync(
                collect($relationData['facilitators'])
                    ->mapWithKeys(fn (array $assignment) => [
                        $facilitators->get($assignment['email'])?->id => ['role_in_workshop' => $assignment['role']],
                    ])
                    ->filter(fn ($pivot, $facilitatorId) => filled($facilitatorId))
                    ->all()
            );

            $workshop->topics()->sync($this->idsFromTitles($topics, $relationData['topics']));
            $workshop->curricula()->sync($this->idsFromTitles($curricula, $relationData['curricula']));
            $workshop->quizzes()->sync($this->idsFromTitles($quizzes, $relationData['quizzes']));

            $equipmentIds = $equipment
                ->filter(fn (Equipment $item) => in_array($item->type, $relationData['equipment_types'], true))
                ->pluck('id')
                ->take(4)
                ->all();
            $workshop->equipment()->sync($equipmentIds);

            $workshop->feedbackQuestions()->sync($feedbackQuestions->take($relationData['feedback_count'])->pluck('id')->all());
            $this->syncBadges($workshop, $badges->take($relationData['badge_count'])->pluck('id')->all());
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function workshops(): array
    {
        $baseDate = Carbon::today()->subDays(42);

        return [
            $this->workshop('Intro to 3D Printing at Loehrtor', 'Gymnasium Am Löhrtor', 'Siegen', $baseDate, 0, ['3D printing'], ['3D Printing Basics'], ['3D Printing Basics - Pre Check'], [['email' => 'anna.keller@flow-siegen.de', 'role' => 'Lead facilitator']], ['3D printer']),
            $this->workshop('Arduino LED Lab BlueBox', 'Jugendzentrum BlueBox Siegen', 'Siegen', $baseDate, 2, ['Arduino electronics'], ['Arduino Electronics Starter'], ['Arduino Starter - Pre Check'], [['email' => 'marco.schneider@flow-siegen.de', 'role' => 'Electronics lead']], ['Arduino kit']),
            $this->workshop('AI Prompting for Study Projects', 'Universität Siegen', 'Siegen', $baseDate, 4, ['AI'], ['AI Prompting for Beginners'], ['AI Prompting - Pre Check'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'AI facilitator']], ['Arduino kit']),
            $this->workshop('Laser Safety Mobile Demo', 'Mittelstand Digital Werkstatt GmbH', 'Kreuztal', $baseDate, 6, ['Laser cutting'], ['Laser Cutting Safety Essentials'], ['Laser Safety - Pre Check'], [['email' => 'jonas.fischer@flow-siegen.de', 'role' => 'Safety lead']], ['Laser engraver']),
            $this->workshop('3D Scanning Objects Workshop', 'Gymnasium Am Löhrtor', 'Siegen', $baseDate, 8, ['3D scanning'], ['3D Scanning Fundamentals'], ['3D Scanning Fundamentals - Practice'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'Scanning coach'], ['email' => 'anna.keller@flow-siegen.de', 'role' => 'Modeling support']], ['3D printer']),
            $this->workshop('Sustainable Printing Challenge', 'Jugendzentrum BlueBox Siegen', 'Siegen', $baseDate, 10, ['3D printing'], ['3D Printing Sustainable Materials'], ['Sustainable 3D Printing - Practice'], [['email' => 'anna.keller@flow-siegen.de', 'role' => 'Prototype coach']], ['3D printer']),
            $this->workshop('Arduino Sensor Data Morning', 'Universität Siegen', 'Siegen', $baseDate, 12, ['Arduino electronics'], ['Arduino Sensors and Data Logging'], ['Arduino Sensors - Assessment'], [['email' => 'marco.schneider@flow-siegen.de', 'role' => 'Lead facilitator'], ['email' => 'user@flow-siegen.de', 'role' => 'Assistant']], ['Arduino kit']),
            $this->workshop('AI Ethics Discussion Lab', 'Gymnasium Am Löhrtor', 'Siegen', $baseDate, 14, ['AI'], ['AI Ethics and Bias Check'], ['AI Ethics - Reflection Quiz'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'Discussion lead']], ['Arduino kit']),
            $this->workshop('Laser Design Workflow Afternoon', 'Mittelstand Digital Werkstatt GmbH', 'Kreuztal', $baseDate, 16, ['Laser cutting'], ['Laser Cutting Design Workflow'], ['Laser Design Workflow - Assessment'], [['email' => 'jonas.fischer@flow-siegen.de', 'role' => 'Design coach']], ['Laser engraver']),
            $this->workshop('Scan Cleanup for Printable Models', 'Universität Siegen', 'Siegen', $baseDate, 18, ['3D scanning', '3D printing'], ['3D Scan Cleanup and Repair'], ['3D Scan Cleanup - Assessment'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'Mesh repair lead'], ['email' => 'anna.keller@flow-siegen.de', 'role' => 'Printing support']], ['3D printer']),
            $this->workshop('Arduino Debugging Clinic', 'Jugendzentrum BlueBox Siegen', 'Siegen', $baseDate, 20, ['Arduino electronics'], ['Arduino Debugging Clinic'], ['Arduino Debugging - Clinic Quiz'], [['email' => 'marco.schneider@flow-siegen.de', 'role' => 'Debugging coach']], ['Arduino kit']),
            $this->workshop('Capstone Sprint Bus Day', 'Universität Siegen', 'Siegen', $baseDate, 22, ['3D printing', 'Laser cutting', 'Arduino electronics', 'AI'], ['Digital Fabrication Capstone Sprint'], ['Digital Fabrication Capstone - Mixed Quiz'], [['email' => 'user@flow-siegen.de', 'role' => 'Workshop coordinator'], ['email' => 'jonas.fischer@flow-siegen.de', 'role' => 'Fabrication lead']], ['3D printer', 'Arduino kit', 'Laser engraver']),
            $this->workshop('3D Printing Post Reflection', 'Gymnasium Am Löhrtor', 'Siegen', $baseDate, 24, ['3D printing'], ['3D Printing Basics'], ['3D Printing Basics - Post Check'], [['email' => 'anna.keller@flow-siegen.de', 'role' => 'Reflection lead']], ['3D printer']),
            $this->workshop('Arduino Post Assessment Session', 'Mittelstand Digital Werkstatt GmbH', 'Kreuztal', $baseDate, 26, ['Arduino electronics'], ['Arduino Electronics Starter'], ['Arduino Starter - Post Check'], [['email' => 'marco.schneider@flow-siegen.de', 'role' => 'Assessment lead'], ['email' => 'jonas.fischer@flow-siegen.de', 'role' => 'Hardware support']], ['Arduino kit']),
            $this->workshop('AI Concepts Reflection Circle', 'Jugendzentrum BlueBox Siegen', 'Siegen', $baseDate, 28, ['AI'], ['AI Concepts and Reflection'], ['AI Concepts - Practice'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'AI coach']], ['Arduino kit']),
            $this->workshop('Laser and Arduino Sign Build', 'Mittelstand Digital Werkstatt GmbH', 'Kreuztal', $baseDate, 30, ['Laser cutting', 'Arduino electronics'], ['Laser Cutting Design Workflow', 'Arduino Electronics Starter'], ['Laser Design Workflow - Assessment', 'Arduino Starter - Pre Check'], [['email' => 'jonas.fischer@flow-siegen.de', 'role' => 'Laser lead'], ['email' => 'marco.schneider@flow-siegen.de', 'role' => 'Electronics lead']], ['Laser engraver', 'Arduino kit']),
            $this->workshop('AI and Fabrication Ideas Lab', 'Universität Siegen', 'Siegen', $baseDate, 32, ['AI', '3D printing'], ['AI Prompting for Beginners', '3D Printing Sustainable Materials'], ['AI Prompting - Pre Check', 'Sustainable 3D Printing - Practice'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'AI lead'], ['email' => 'anna.keller@flow-siegen.de', 'role' => 'Prototype coach']], ['3D printer']),
            $this->workshop('Scanning Heritage Objects', 'Gymnasium Am Löhrtor', 'Siegen', $baseDate, 34, ['3D scanning'], ['3D Scanning Fundamentals'], ['3D Scanning Fundamentals - Practice'], [['email' => 'lena.weber@flow-siegen.de', 'role' => 'Scanning lead']], ['3D printer']),
            $this->workshop('Mobile FabLab Open Workshop', 'Jugendzentrum BlueBox Siegen', 'Siegen', $baseDate, 36, ['3D printing', 'Arduino electronics', 'Laser cutting'], ['Digital Fabrication Capstone Sprint', 'Arduino Debugging Clinic'], ['Digital Fabrication Capstone - Mixed Quiz', 'Arduino Debugging - Clinic Quiz'], [['email' => 'user@flow-siegen.de', 'role' => 'Coordinator'], ['email' => 'marco.schneider@flow-siegen.de', 'role' => 'Electronics table']], ['3D printer', 'Arduino kit', 'Laser engraver']),
            $this->workshop('Advanced Prototype Showcase', 'Universität Siegen', 'Siegen', $baseDate, 38, ['3D printing', '3D scanning', 'AI'], ['3D Scan Cleanup and Repair', 'AI Ethics and Bias Check'], ['3D Scan Cleanup - Assessment', 'AI Ethics - Reflection Quiz'], [['email' => 'anna.keller@flow-siegen.de', 'role' => 'Prototype lead'], ['email' => 'lena.weber@flow-siegen.de', 'role' => 'Reflection lead']], ['3D printer']),
        ];
    }

    /**
     * @param  list<string>  $topicTitles
     * @param  list<string>  $curriculumTitles
     * @param  list<string>  $quizTitles
     * @param  list<array{email: string, role: string}>  $facilitators
     * @param  list<string>  $equipmentTypes
     * @return array<string, mixed>
     */
    private function workshop(
        string $title,
        string $organization,
        string $location,
        Carbon $baseDate,
        int $dayOffset,
        array $topicTitles,
        array $curriculumTitles,
        array $quizTitles,
        array $facilitators,
        array $equipmentTypes
    ): array {
        return [
            'title' => $title,
            'organization' => $organization,
            'description' => "Seeded workshop for {$title}.",
            'workshop_location' => $location,
            ...$this->coordinatesFor($title, $organization, $location),
            'workshop_date' => $baseDate->copy()->addDays($dayOffset)->toDateString(),
            'starting_time' => '10:00',
            'ending_time' => '13:00',
            'is_dynamic_feedback' => true,
            'expected_participants_count' => 18 + ($dayOffset % 8),
            'actual_participants_count' => 0,
            'received_feedback_count' => 0,
            'indoor_or_outdoor' => $dayOffset % 3 === 0 ? 'hybrid' : 'indoor',
            'power_available' => true,
            'toilet_available' => true,
            'wifi_available' => $dayOffset % 4 !== 0,
            'weather_condition' => $dayOffset % 3 === 0 ? 'Variable' : 'Clear',
            'bus_parking_condition' => 'Parking confirmed near workshop location.',
            'facilitators' => $facilitators,
            'topics' => $topicTitles,
            'curricula' => $curriculumTitles,
            'quizzes' => $quizTitles,
            'equipment_types' => $equipmentTypes,
            'badge_count' => 2,
            'feedback_count' => 4,
        ];
    }

    /**
     * @return array{latitude: float|null, longitude: float|null}
     */
    private function coordinatesFor(string $title, string $organization, string $location): array
    {
        $coordinates = [
            'Intro to 3D Printing at Loehrtor' => [50.8756, 8.0208],
            'Arduino LED Lab BlueBox' => [50.8721, 8.0182],
            'AI Prompting for Study Projects' => [50.9118, 8.0247],
            'Laser Safety Mobile Demo' => [50.9608, 7.9881],
            '3D Scanning Objects Workshop' => [50.8788, 8.0135],
            'Sustainable Printing Challenge' => [50.8695, 8.0297],
            'Arduino Sensor Data Morning' => [50.8841, 8.0414],
            'AI Ethics Discussion Lab' => [50.8668, 8.0069],
            'Laser Design Workflow Afternoon' => [50.9557, 7.9978],
            'Scan Cleanup for Printable Models' => [50.9007, 8.0284],
            'Arduino Debugging Clinic' => [50.8324, 8.0202],
            'Capstone Sprint Bus Day' => [50.9135, 8.1084],
            '3D Printing Post Reflection' => [50.8159, 8.1005],
            'Arduino Post Assessment Session' => [51.0525, 8.3917],
            'AI Concepts Reflection Circle' => [50.9333, 8.4167],
            'Laser and Arduino Sign Build' => [50.9895, 8.2522],
            'AI and Fabrication Ideas Lab' => [50.9094, 7.9956],
            'Scanning Heritage Objects' => [50.7960, 7.8727],
            'Mobile FabLab Open Workshop' => [50.9767, 7.9838],
            'Advanced Prototype Showcase' => [50.8892, 8.0758],
            'Gymnasium Am Löhrtor' => [50.8756, 8.0208],
            'Jugendzentrum BlueBox Siegen' => [50.8721, 8.0182],
            'Universität Siegen' => [50.9118, 8.0247],
            'Mittelstand Digital Werkstatt GmbH' => [50.9608, 7.9881],
            'Siegen' => [50.8748, 8.0243],
            'Kreuztal' => [50.9608, 7.9881],
            'Netphen' => [50.9135, 8.1084],
            'Wilnsdorf' => [50.8162, 8.1002],
            'Bad Berleburg' => [51.0525, 8.3917],
            'Bad Laasphe' => [50.9333, 8.4167],
            'Erndtebrück' => [50.9895, 8.2522],
        ];

        [$latitude, $longitude] = $coordinates[$title] ?? $coordinates[$organization] ?? $coordinates[$location] ?? [null, null];

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<string, mixed>  $modelsByTitle
     * @param  list<string>  $titles
     * @return list<int>
     */
    private function idsFromTitles($modelsByTitle, array $titles): array
    {
        return collect($titles)
            ->map(fn (string $title) => $modelsByTitle->get($title)?->id)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $badgeIds
     */
    private function syncBadges(Workshop $workshop, array $badgeIds): void
    {
        $existing = $workshop->workshopBadges()->get()->keyBy('badge_id');

        $workshop->workshopBadges()
            ->whereNotIn('badge_id', $badgeIds)
            ->delete();

        collect($badgeIds)
            ->reject(fn (int $badgeId) => $existing->has($badgeId))
            ->each(fn (int $badgeId) => WorkshopBadge::create([
                'workshop_id' => $workshop->id,
                'badge_id' => $badgeId,
                'guid' => (string) Str::uuid(),
            ]));
    }
}
