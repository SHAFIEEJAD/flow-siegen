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
            ->with('quiz.curriculum:id,title,version')
            ->whereNotNull('score')
            ->get();
        $equipmentIssues = WorkshopEquipment::query()
            ->with([
                'equipment:id,name,status,last_maintenance_date',
                'workshop:id,title,workshop_date',
                'reporter:id,name',
            ])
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
                    'label' => 'Feedback',
                    'color' => '#c2410c',
                    'values' => $months->map(fn (Carbon $month) => $feedback
                        ->filter(fn (ParticipantFeedback $item) => ($item->submitted_at ?: $item->created_at)?->isSameMonth($month))
                        ->count())->values(),
                ],
                [
                    'label' => 'Participants',
                    'color' => '#2563eb',
                    'values' => $months->map(fn (Carbon $month) => $workshops
                        ->filter(fn (Workshop $workshop) => $workshop->workshop_date?->isSameMonth($month))
                        ->sum(fn (Workshop $workshop) => $this->workshopParticipantTotal($workshop)))->values(),
                ],
            ],
        ];
    }

    private function workshopParticipantTotal(Workshop $workshop): int
    {
        if ((int) $workshop->actual_participants_count > 0) {
            return (int) $workshop->actual_participants_count;
        }

        return (int) ($workshop->participants_count ?? 0);
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @param  Collection<int, QuizAttempt>  $quizAttempts
     * @return array<string, mixed>
     */
    private function educationalImpact(Collection $workshops, Collection $feedback, Collection $quizAttempts): array
    {
        $topCurriculum = $this->topRatedCurriculum($workshops, $feedback);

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
            'mapPoints' => $this->impactMapPoints($workshops, $feedback),
            'topCurriculum' => $topCurriculum ?: ['label' => 'No rated curriculum yet', 'value' => null],
            'topQuizCurriculum' => $this->topQuizCurriculum($quizAttempts) ?: ['label' => 'No quiz results yet', 'value' => null],
            'topTopics' => $topTopics->isNotEmpty() ? $topTopics : collect([
                ['label' => '3D Printing', 'value' => 0],
                ['label' => 'AI & Robotics', 'value' => 0],
                ['label' => 'Laser Cutting', 'value' => 0],
            ]),
            'highestRatedFacilitator' => $facilitatorRatings ?: ['label' => 'No facilitator ratings yet', 'value' => null],
        ];
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return array{label: string, value: float, feedback_count: int}|null
     */
    private function topRatedCurriculum(Collection $workshops, Collection $feedback): ?array
    {
        return $workshops
            ->flatMap(function (Workshop $workshop) use ($feedback) {
                $workshopFeedback = $feedback
                    ->where('workshop_id', $workshop->id)
                    ->whereNotNull('rating_overall');

                return $workshop->curricula->map(fn (Curriculum $curriculum) => [
                    'id' => $curriculum->id,
                    'label' => $curriculum->title.' v'.$curriculum->version,
                    'ratings' => $workshopFeedback->pluck('rating_overall'),
                ]);
            })
            ->filter(fn (array $item) => $item['ratings']->isNotEmpty())
            ->groupBy('id')
            ->map(function (Collection $items) {
                $ratings = $items->flatMap(fn (array $item) => $item['ratings']);

                return [
                    'label' => $items->first()['label'],
                    'value' => round($ratings->avg(), 1),
                    'feedback_count' => $ratings->count(),
                ];
            })
            ->sort(fn (array $first, array $second) => [$second['value'], $second['feedback_count']] <=> [$first['value'], $first['feedback_count']])
            ->values()
            ->first();
    }

    /**
     * @param  Collection<int, QuizAttempt>  $quizAttempts
     * @return array{label: string, value: float, attempt_count: int}|null
     */
    private function topQuizCurriculum(Collection $quizAttempts): ?array
    {
        return $quizAttempts
            ->filter(fn (QuizAttempt $attempt) => $attempt->quiz?->curriculum && (float) ($attempt->quiz?->max_score ?? 0) > 0)
            ->groupBy(fn (QuizAttempt $attempt) => $attempt->quiz->curriculum->id)
            ->map(function (Collection $attempts) {
                $firstAttempt = $attempts->first();
                $curriculum = $firstAttempt->quiz->curriculum;
                $percentages = $attempts->map(fn (QuizAttempt $attempt) => ((float) $attempt->score / (float) $attempt->quiz->max_score) * 100);

                return [
                    'label' => $curriculum->title.' v'.$curriculum->version,
                    'value' => round($percentages->avg()),
                    'attempt_count' => $attempts->count(),
                ];
            })
            ->sort(fn (array $first, array $second) => [$second['value'], $second['attempt_count']] <=> [$first['value'], $first['attempt_count']])
            ->values()
            ->first();
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return Collection<int, array<string, mixed>>
     */
    private function impactMapPoints(Collection $workshops, Collection $feedback): Collection
    {
        return $workshops
            ->filter(fn (Workshop $workshop) => $workshop->latitude !== null && $workshop->longitude !== null)
            ->map(function (Workshop $workshop) use ($feedback) {
                $workshopFeedback = $feedback
                    ->where('workshop_id', $workshop->id)
                    ->whereNotNull('rating_overall');
                $rating = $workshopFeedback->avg('rating_overall');

                $rating = $rating ? round($rating, 1) : null;
                $participants = $this->workshopParticipantTotal($workshop);

                return [
                    'id' => $workshop->id,
                    'name' => $workshop->title,
                    'location' => $workshop->workshop_location,
                    'date' => $workshop->workshop_date?->toDateString(),
                    'coordinates' => [(float) $workshop->longitude, (float) $workshop->latitude],
                    'participants' => $participants,
                    'expected_participants' => (int) ($workshop->expected_participants_count ?? 0),
                    'feedback_count' => $workshopFeedback->count(),
                    'rating' => $rating,
                    'level' => $this->impactLevel($rating, $participants),
                    'curricula' => $workshop->curricula
                        ->map(fn (Curriculum $curriculum) => $curriculum->title.' v'.$curriculum->version)
                        ->values(),
                    'topics' => $workshop->topics->pluck('title')->values(),
                ];
            })
            ->values();
    }

    private function impactLevel(?float $rating, int $participants): string
    {
        if ($rating === null) {
            return 'medium';
        }

        return $rating >= 3.5 ? 'high' : 'low';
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
            ->get(['id', 'name', 'last_maintenance_date'])
            ->map(fn (Equipment $equipment) => [
                'type' => 'maintenance_overdue',
                'equipment_id' => $equipment->id,
                'label' => $equipment->name,
                'value' => $equipment->last_maintenance_date?->diffForHumans(),
            ]);

        $reportedIssues = $equipmentIssues
            ->filter(fn (WorkshopEquipment $issue) => $issue->equipment?->status === 'unavailable')
            ->map(fn (WorkshopEquipment $issue) => [
                'type' => 'reported_issue',
                'equipment_id' => $issue->equipment_id,
                'label' => $issue->equipment?->name ?: 'Unknown equipment',
                'value' => $issue->notes ?: 'Reported issue',
                'workshop' => $issue->workshop?->title,
                'reported_by' => $issue->reporter?->name,
            ])
            ->values();

        return [
            'problematicEquipment' => $problematicEquipment->isNotEmpty() ? $problematicEquipment : collect([
                ['label' => 'Laser Cutter', 'value' => 0],
                ['label' => '3D Printer #2', 'value' => 0],
                ['label' => 'Mobile WiFi Router', 'value' => 0],
            ]),
            'equipmentInventory' => Equipment::query()
                ->withCount([
                    'workshopEquipment as issue_count' => fn ($query) => $query->where('issue_reported', true),
                ])
                ->orderBy('type')
                ->orderBy('name')
                ->get(['id', 'name', 'type', 'model', 'status', 'location', 'last_maintenance_date'])
                ->map(fn (Equipment $equipment) => [
                    'id' => $equipment->id,
                    'name' => $equipment->name,
                    'type' => $equipment->type,
                    'model' => $equipment->model,
                    'status' => $equipment->status,
                    'location' => $equipment->location,
                    'last_maintenance_date' => $equipment->last_maintenance_date?->toDateString(),
                    'issue_count' => $equipment->status === 'unavailable' ? (int) $equipment->issue_count : 0,
                ]),
            'maintenanceOverdue' => $reportedIssues->concat($maintenanceOverdue)->values(),
            'openIssues' => $reportedIssues->count(),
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
