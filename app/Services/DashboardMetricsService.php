<?php

namespace App\Services;

use App\Models\Curriculum;
use App\Models\Equipment;
use App\Models\Participant;
use App\Models\ParticipantFeedback;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopEquipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DashboardMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function metrics(): array
    {
        $now = now();

        $workshops = Workshop::query()
            ->with(['curricula:id,title,version', 'topics:id,title', 'facilitators:id,name'])
            ->withCount('participants')
            ->get();
        $feedback = ParticipantFeedback::query()->get();
        $quizAttempts = QuizAttempt::query()
            ->with('quiz:id,curriculum_id,title,quiz_type')
            ->whereNotNull('score')
            ->get();
        $equipmentIssues = WorkshopEquipment::query()
            ->with('equipment:id,name,status,last_maintenance_date')
            ->where('issue_reported', true)
            ->get();

        return [
            'kpis' => $this->kpis($workshops, $feedback, $quizAttempts, $equipmentIssues, $now),
            'activity' => $this->activityTimeline($workshops, $feedback, $now),
            'impact' => $this->educationalImpact($workshops, $feedback, $quizAttempts),
            'feedbackIntelligence' => $this->feedbackIntelligence($feedback),
            'operations' => $this->operations($equipmentIssues),
        ];
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @param  Collection<int, QuizAttempt>  $quizAttempts
     * @param  Collection<int, WorkshopEquipment>  $equipmentIssues
     * @return array<int, array<string, string>>
     */
    private function kpis(Collection $workshops, Collection $feedback, Collection $quizAttempts, Collection $equipmentIssues, Carbon $now): array
    {
        $averageRating = $feedback->whereNotNull('rating_overall')->avg('rating_overall');
        $quizImprovement = $this->quizImprovement($quizAttempts);
        $activeCurricula = Curriculum::query()->whereHas('workshops')->count();
        $issuesThisMonth = $equipmentIssues->filter(fn (WorkshopEquipment $issue) => $issue->created_at?->isSameMonth($now))->count();

        return [
            [
                'label' => 'Total Workshops',
                'value' => number_format($workshops->count()),
                'detail' => 'Documented FabLab activities',
            ],
            [
                'label' => 'Total Participants',
                'value' => number_format(Participant::query()->count()),
                'detail' => 'Registered learners',
            ],
            [
                'label' => 'Average Workshop Rating',
                'value' => $averageRating ? number_format($averageRating, 1).'/5' : 'No ratings yet',
                'detail' => 'Overall feedback score',
            ],
            [
                'label' => 'Average Quiz Improvement',
                'value' => $quizImprovement === null ? 'No paired quizzes' : sprintf('%+d%%', round($quizImprovement)),
                'detail' => 'Post vs. pre score signal',
            ],
            [
                'label' => 'Active Curricula',
                'value' => number_format($activeCurricula),
                'detail' => 'Used in workshops',
            ],
            [
                'label' => 'Equipment Issues This Month',
                'value' => number_format($issuesThisMonth),
                'detail' => 'Open operational signals',
            ],
        ];
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return array<string, mixed>
     */
    private function activityTimeline(Collection $workshops, Collection $feedback, Carbon $now): array
    {
        $months = collect(range(11, 0))
            ->map(fn (int $monthsBack) => $now->copy()->subMonths($monthsBack)->startOfMonth());

        return [
            'labels' => $months->map(fn (Carbon $month) => $month->format('M y'))->values(),
            'series' => [
                [
                    'label' => 'Workshops',
                    'color' => '#0f766e',
                    'values' => $months->map(fn (Carbon $month) => $workshops
                        ->filter(fn (Workshop $workshop) => $workshop->workshop_date?->isSameMonth($month))
                        ->count())->values(),
                ],
                [
                    'label' => 'Participants',
                    'color' => '#2563eb',
                    'values' => $months->map(fn (Carbon $month) => $workshops
                        ->filter(fn (Workshop $workshop) => $workshop->workshop_date?->isSameMonth($month))
                        ->sum(fn (Workshop $workshop) => $workshop->actual_participants_count ?: $workshop->participants_count ?? 0))->values(),
                ],
                [
                    'label' => 'Feedback',
                    'color' => '#c2410c',
                    'values' => $months->map(fn (Carbon $month) => $feedback
                        ->filter(fn (ParticipantFeedback $item) => ($item->submitted_at ?: $item->created_at)?->isSameMonth($month))
                        ->count())->values(),
                ],
            ],
        ];
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @param  Collection<int, QuizAttempt>  $quizAttempts
     * @return array<string, mixed>
     */
    private function educationalImpact(Collection $workshops, Collection $feedback, Collection $quizAttempts): array
    {
        $topCurriculum = $workshops
            ->flatMap->curricula
            ->countBy(fn (Curriculum $curriculum) => $curriculum->title.' v'.$curriculum->version)
            ->sortDesc()
            ->take(1)
            ->map(fn (int $count, string $label) => ['label' => $label, 'value' => $count])
            ->first();

        $topTopics = $workshops
            ->flatMap->topics
            ->countBy('title')
            ->sortDesc()
            ->take(4)
            ->map(fn (int $count, string $label) => ['label' => $label, 'value' => $count])
            ->values();

        $facilitatorRatings = $workshops
            ->flatMap(fn (Workshop $workshop) => $workshop->facilitators->map(fn (User $facilitator) => [
                'id' => $facilitator->id,
                'name' => $facilitator->name,
                'rating' => $feedback->where('workshop_id', $workshop->id)->whereNotNull('rating_facilitator')->avg('rating_facilitator'),
            ]))
            ->filter(fn (array $item) => $item['rating'] !== null)
            ->groupBy('id')
            ->map(fn (Collection $items) => [
                'label' => $items->first()['name'],
                'value' => round($items->avg('rating'), 1),
            ])
            ->sortByDesc('value')
            ->values()
            ->first();

        return [
            'quizImprovement' => $this->quizImprovement($quizAttempts),
            'topCurriculum' => $topCurriculum ?: ['label' => 'No curriculum activity yet', 'value' => 0],
            'topTopics' => $topTopics->isNotEmpty() ? $topTopics : collect([
                ['label' => '3D Printing', 'value' => 0],
                ['label' => 'AI & Robotics', 'value' => 0],
                ['label' => 'Laser Cutting', 'value' => 0],
            ]),
            'highestRatedFacilitator' => $facilitatorRatings ?: ['label' => 'No facilitator ratings yet', 'value' => null],
        ];
    }

    /**
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return array<string, mixed>
     */
    private function feedbackIntelligence(Collection $feedback): array
    {
        $texts = $feedback->pluck('written_feedback')->filter()->values();
        $themeKeywords = [
            'Hands-on activities' => ['hands on', 'hands-on', 'practical', 'activity', 'build', 'try'],
            'Facilitator friendliness' => ['friendly', 'helpful', 'patient', 'supportive', 'explained'],
            '3D printer excitement' => ['3d printer', '3d printing', 'printed', 'printer'],
            'Workshop pacing too fast' => ['too fast', 'fast', 'rushed', 'pace', 'pacing'],
            'Not enough devices' => ['device', 'devices', 'laptop', 'computer', 'tablet'],
            'WiFi instability' => ['wifi', 'wi-fi', 'internet', 'connection'],
            'Clear explanations' => ['clear', 'understand', 'clarity', 'simple'],
            'More time needed' => ['more time', 'longer', 'short', 'time'],
        ];

        $themes = collect($themeKeywords)
            ->map(fn (array $keywords, string $label) => [
                'label' => $label,
                'value' => $texts->filter(fn (string $text) => Str::contains(Str::lower($text), $keywords))->count(),
            ])
            ->filter(fn (array $theme) => $theme['value'] > 0)
            ->sortByDesc('value')
            ->values();

        $sentiment = [
            'positive' => $feedback->filter(fn (ParticipantFeedback $item) => ($item->rating_overall ?? 0) >= 4)->count(),
            'neutral' => $feedback->filter(fn (ParticipantFeedback $item) => $item->rating_overall === 3 || $item->rating_overall === null)->count(),
            'negative' => $feedback->filter(fn (ParticipantFeedback $item) => ($item->rating_overall ?? 5) <= 2)->count(),
        ];

        return [
            'positiveThemes' => $this->themesFor($themes, ['Hands-on activities', 'Facilitator friendliness', '3D printer excitement', 'Clear explanations']),
            'bottlenecks' => $this->themesFor($themes, ['WiFi instability', 'Workshop pacing too fast', 'Not enough devices', 'More time needed']),
            'tagCloud' => $themes->isNotEmpty() ? $themes->take(10)->values() : collect([
                ['label' => 'hands-on', 'value' => 3],
                ['label' => 'pacing', 'value' => 2],
                ['label' => 'devices', 'value' => 2],
                ['label' => 'friendly', 'value' => 2],
                ['label' => '3D printing', 'value' => 2],
            ]),
            'sentiment' => $sentiment,
        ];
    }

    /**
     * @param  Collection<int, array{label: string, value: int}>  $themes
     * @param  array<int, string>  $labels
     * @return Collection<int, array{label: string, value: int}>
     */
    private function themesFor(Collection $themes, array $labels): Collection
    {
        $selected = $themes->whereIn('label', $labels)->values();

        return $selected->isNotEmpty() ? $selected : collect($labels)->take(3)->map(fn (string $label) => [
            'label' => $label,
            'value' => 0,
        ]);
    }

    /**
     * @param  Collection<int, WorkshopEquipment>  $equipmentIssues
     * @return array<string, mixed>
     */
    private function operations(Collection $equipmentIssues): array
    {
        $problematicEquipment = $equipmentIssues
            ->groupBy('equipment_id')
            ->map(fn (Collection $issues) => [
                'label' => $issues->first()->equipment?->name ?: 'Unknown equipment',
                'value' => $issues->count(),
            ])
            ->sortByDesc('value')
            ->values();

        $maintenanceOverdue = Equipment::query()
            ->whereNotNull('last_maintenance_date')
            ->where('last_maintenance_date', '<', now()->subMonths(6)->toDateString())
            ->orderBy('last_maintenance_date')
            ->limit(5)
            ->get(['name', 'last_maintenance_date'])
            ->map(fn (Equipment $equipment) => [
                'label' => $equipment->name,
                'value' => $equipment->last_maintenance_date?->diffForHumans(),
            ]);

        return [
            'problematicEquipment' => $problematicEquipment->isNotEmpty() ? $problematicEquipment : collect([
                ['label' => 'Laser Cutter', 'value' => 0],
                ['label' => '3D Printer #2', 'value' => 0],
                ['label' => 'Mobile WiFi Router', 'value' => 0],
            ]),
            'maintenanceOverdue' => $maintenanceOverdue,
            'openIssues' => $equipmentIssues->count(),
            'issueTrend' => $equipmentIssues
                ->groupBy(fn (WorkshopEquipment $issue) => $issue->created_at?->format('M y') ?: 'Unknown')
                ->map(fn (Collection $issues, string $label) => ['label' => $label, 'value' => $issues->count()])
                ->values(),
        ];
    }

    /**
     * @param  Collection<int, QuizAttempt>  $quizAttempts
     */
    private function quizImprovement(Collection $quizAttempts): ?float
    {
        $preAverage = $quizAttempts
            ->filter(fn (QuizAttempt $attempt) => Str::contains(Str::lower((string) $attempt->quiz?->quiz_type), 'pre'))
            ->avg('score');
        $postAverage = $quizAttempts
            ->filter(fn (QuizAttempt $attempt) => Str::contains(Str::lower((string) $attempt->quiz?->quiz_type), 'post'))
            ->avg('score');

        if ($preAverage === null || $postAverage === null || (float) $preAverage === 0.0) {
            return null;
        }

        return (((float) $postAverage - (float) $preAverage) / (float) $preAverage) * 100;
    }
}
