<?php

namespace App\Services;

use App\Models\Curriculum;
use App\Models\Equipment;
use App\Models\LlmAnalysis;
use App\Models\Participant;
use App\Models\ParticipantFeedback;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopEquipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
        $feedback = $this->feedbackSourceRecords();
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
            'activityRanges' => $this->activityTimelines($workshops, $feedback, $now),
            'facilitatorWorkshopRatings' => $this->facilitatorWorkshopRatingTimelines($workshops, $feedback, $now),
            'impact' => $this->educationalImpact($workshops, $feedback, $quizAttempts),
            'feedbackIntelligence' => $this->feedbackIntelligenceMetrics($feedback),
            'operations' => $this->operations($equipmentIssues),
        ];
    }

    /**
     * @param  Collection<int, ParticipantFeedback>|null  $feedback
     * @return array<string, mixed>
     */
    public function feedbackIntelligenceMetrics(?Collection $feedback = null): array
    {
        return $this->feedbackIntelligence($feedback ?: $this->feedbackSourceRecords());
    }

    /**
     * @return Collection<int, ParticipantFeedback>
     */
    private function feedbackSourceRecords(): Collection
    {
        return ParticipantFeedback::query()
            ->with([
                'workshop:id,title,workshop_date,workshop_location',
                'participant:id,username,email',
                'dynamicAnswers.feedbackQuestion:id,title',
            ])
            ->latest('submitted_at')
            ->latest()
            ->get();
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
    private function activityTimeline(Collection $workshops, Collection $feedback, Carbon $now, int $monthCount = 12): array
    {
        $months = $this->timelineMonths($now, $monthCount);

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

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return array<string, array<string, mixed>>
     */
    private function activityTimelines(Collection $workshops, Collection $feedback, Carbon $now): array
    {
        return collect($this->timelineRangeOptions())
            ->mapWithKeys(fn (int $monthCount, string $key) => [
                $key => $this->activityTimeline($workshops, $feedback, $now, $monthCount),
            ])
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function timelineRangeOptions(): array
    {
        return [
            'annual' => 12,
            'sixMonths' => 6,
            'threeMonths' => 3,
        ];
    }

    /**
     * @return Collection<int, Carbon>
     */
    private function timelineMonths(Carbon $now, int $monthCount): Collection
    {
        return collect(range($monthCount - 1, 0))
            ->map(fn (int $monthsBack) => $now->copy()->subMonths($monthsBack)->startOfMonth());
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return array<string, array<string, mixed>>
     */
    private function facilitatorWorkshopRatingTimelines(Collection $workshops, Collection $feedback, Carbon $now): array
    {
        return collect($this->timelineRangeOptions())
            ->mapWithKeys(fn (int $monthCount, string $key) => [
                $key => $this->facilitatorWorkshopRatingTimeline($workshops, $feedback, $now, $monthCount),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return array<string, mixed>
     */
    private function facilitatorWorkshopRatingTimeline(Collection $workshops, Collection $feedback, Carbon $now, int $monthCount): array
    {
        $months = $this->timelineMonths($now, $monthCount);
        $rangeStart = $months->first()->copy()->startOfMonth();
        $rangeEnd = $now->copy()->endOfMonth();
        $rangeSeconds = max(1, $rangeStart->diffInSeconds($rangeEnd));
        $colors = ['#0f766e', '#c2410c', '#2563eb', '#7c3aed', '#be123c', '#4d7c0f', '#0891b2', '#a16207'];

        $series = $workshops
            ->filter(fn (Workshop $workshop) => $workshop->workshop_date
                && $workshop->workshop_date->betweenIncluded($rangeStart, $rangeEnd))
            ->flatMap(function (Workshop $workshop) use ($feedback, $rangeStart, $rangeSeconds) {
                $rating = $feedback
                    ->where('workshop_id', $workshop->id)
                    ->whereNotNull('rating_facilitator')
                    ->avg('rating_facilitator');

                if ($rating === null) {
                    return collect();
                }

                $position = $rangeStart->diffInSeconds($workshop->workshop_date->copy()->startOfDay()) / $rangeSeconds;

                return $workshop->facilitators->map(fn (User $facilitator) => [
                    'facilitator_id' => $facilitator->id,
                    'facilitator' => $facilitator->name,
                    'workshop_id' => $workshop->id,
                    'workshop' => $workshop->title,
                    'date' => $workshop->workshop_date->toDateString(),
                    'rating' => round((float) $rating, 1),
                    'position' => max(0, min(1, $position)),
                ]);
            })
            ->groupBy('facilitator_id')
            ->values()
            ->map(function (Collection $points, int $index) use ($colors) {
                $orderedPoints = $points
                    ->sortBy('date')
                    ->values();

                return [
                    'facilitator_id' => $orderedPoints->first()['facilitator_id'],
                    'label' => $orderedPoints->first()['facilitator'],
                    'color' => $colors[$index % count($colors)],
                    'latest' => $orderedPoints->last()['rating'],
                    'points' => $orderedPoints,
                ];
            })
            ->sortBy('label')
            ->values();

        return [
            'labels' => $months->map(fn (Carbon $month) => $month->format('M y'))->values(),
            'series' => $series,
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
        $themeKeywords = $this->feedbackThemeKeywords();

        $themes = collect($themeKeywords)
            ->map(fn (array $config, string $label) => [
                'label' => $label,
                'type' => $config['type'],
                'value' => $texts->filter(fn (string $text) => Str::contains(Str::lower($text), $config['keywords']))->count(),
            ])
            ->filter(fn (array $theme) => $theme['value'] > 0)
            ->sortByDesc('value')
            ->values();

        $sentiment = [
            'positive' => $feedback->filter(fn (ParticipantFeedback $item) => ($item->rating_overall ?? 0) >= 4)->count(),
            'neutral' => $feedback->filter(fn (ParticipantFeedback $item) => $item->rating_overall === 3 || $item->rating_overall === null)->count(),
            'negative' => $feedback->filter(fn (ParticipantFeedback $item) => ($item->rating_overall ?? 5) <= 2)->count(),
        ];

        $repeatedStatements = $this->repeatedFeedbackStatements($feedback, $themes);

        return [
            'positiveThemes' => $this->themesFor($themes, ['Hands-on activities', 'Facilitator friendliness', '3D printer excitement', 'Clear explanations']),
            'bottlenecks' => $this->themesFor($themes, ['WiFi instability', 'Workshop pacing too fast', 'Not enough devices', 'More time needed']),
            'tagCloud' => $repeatedStatements->isNotEmpty() ? $repeatedStatements->take(10)->map(fn (array $item) => [
                'label' => $item['label'],
                'type' => $item['type'],
                'value' => $item['value'],
            ])->values() : collect([
                ['label' => 'hands-on', 'type' => 'strength', 'value' => 3],
                ['label' => 'pacing', 'type' => 'complaint', 'value' => 2],
                ['label' => 'devices', 'type' => 'complaint', 'value' => 2],
                ['label' => 'friendly', 'type' => 'strength', 'value' => 2],
                ['label' => '3D printing', 'type' => 'strength', 'value' => 2],
            ]),
            'repeatedStatements' => $repeatedStatements,
            'sentiment' => $sentiment,
            'coverage' => [
                'feedback_count' => $feedback->count(),
                'workshop_count' => $feedback->pluck('workshop_id')->unique()->count(),
                'comment_count' => $this->feedbackEvidenceComments($feedback)->count(),
                'nlp_statement_count' => $this->jsonbAnalysisStatements()->sum('value'),
            ],
        ];
    }

    /**
     * @return array<string, array{type: string, keywords: array<int, string>}>
     */
    private function feedbackThemeKeywords(): array
    {
        return [
            'Hands-on activities' => ['type' => 'strength', 'keywords' => ['hands on', 'hands-on', 'practical', 'activity', 'build', 'try']],
            'Facilitator friendliness' => ['type' => 'strength', 'keywords' => ['friendly', 'helpful', 'patient', 'supportive', 'explained', 'calm', 'hints']],
            '3D printer excitement' => ['type' => 'strength', 'keywords' => ['3d printer', '3d printing', 'printed', 'printer']],
            'Clear explanations' => ['type' => 'strength', 'keywords' => ['clear', 'understand', 'clarity', 'simple', 'explained', 'explanations']],
            'Workshop pacing too fast' => ['type' => 'complaint', 'keywords' => ['too fast', 'fast', 'rushed', 'pace', 'pacing', 'slower']],
            'Not enough devices' => ['type' => 'complaint', 'keywords' => ['device', 'devices', 'laptop', 'computer', 'tablet']],
            'WiFi instability' => ['type' => 'complaint', 'keywords' => ['wifi', 'wi-fi', 'internet', 'connection']],
            'More time needed' => ['type' => 'complaint', 'keywords' => ['more time', 'longer', 'short', 'time']],
        ];
    }

    /**
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @param  Collection<int, array{label: string, type: string, value: int}>  $keywordThemes
     * @return Collection<int, array<string, mixed>>
     */
    private function repeatedFeedbackStatements(Collection $feedback, Collection $keywordThemes): Collection
    {
        $comments = $this->feedbackEvidenceComments($feedback);
        $analysisStatements = $this->jsonbAnalysisStatements();

        return $keywordThemes
            ->concat($analysisStatements)
            ->groupBy(fn (array $item) => mb_strtolower($item['type'].'|'.$item['label']))
            ->map(function (Collection $items) use ($comments) {
                $first = $items->first();
                $type = $first['type'];
                $label = $first['label'];
                $keywords = $this->keywordsForStatement($label);
                $analysisWorkshopIds = $items
                    ->flatMap(fn (array $item) => $item['workshop_ids'] ?? [])
                    ->filter()
                    ->unique()
                    ->values();

                $matchedComments = $comments
                    ->filter(function (array $comment) use ($keywords, $type, $analysisWorkshopIds) {
                        $textMatches = Str::contains(Str::lower($comment['text']), $keywords);
                        $workshopMatches = $analysisWorkshopIds->contains($comment['workshop_id']);

                        if (! $textMatches && ! $workshopMatches) {
                            return false;
                        }

                        return $textMatches || $comment['sentiment'] === $this->sentimentForStatementType($type);
                    })
                    ->values();

                if ($matchedComments->isEmpty() && $analysisWorkshopIds->isNotEmpty()) {
                    $matchedComments = $comments
                        ->whereIn('workshop_id', $analysisWorkshopIds->all())
                        ->filter(fn (array $comment) => $comment['sentiment'] === $this->sentimentForStatementType($type))
                        ->values();
                }

                if ($matchedComments->isEmpty() && $analysisWorkshopIds->isNotEmpty()) {
                    $matchedComments = $comments
                        ->whereIn('workshop_id', $analysisWorkshopIds->all())
                        ->values();
                }

                $value = max((int) $items->sum('value'), $matchedComments->count(), $analysisWorkshopIds->count());

                return [
                    'label' => $label,
                    'type' => $type,
                    'value' => $value,
                    'source' => $items->pluck('source')->contains('nlp_jsonb') ? 'nlp_jsonb' : 'feedback_text',
                    'workshops' => $this->workshopsForStatement($matchedComments, $analysisWorkshopIds),
                ];
            })
            ->filter(fn (array $item) => $item['value'] > 0 && count($item['workshops']) > 0)
            ->sort(fn (array $first, array $second) => [$second['value'], $first['label']] <=> [$first['value'], $second['label']])
            ->values();
    }

    /**
     * @param  Collection<int, ParticipantFeedback>  $feedback
     * @return Collection<int, array<string, mixed>>
     */
    private function feedbackEvidenceComments(Collection $feedback): Collection
    {
        return $feedback
            ->flatMap(function (ParticipantFeedback $item) {
                $base = [
                    'feedback_id' => $item->id,
                    'workshop_id' => $item->workshop_id,
                    'workshop_title' => $item->workshop?->title ?: 'Unknown workshop',
                    'workshop_date' => $item->workshop?->workshop_date?->toDateString(),
                    'participant' => $item->participant?->username ?: 'Participant',
                    'rating_overall' => $item->rating_overall,
                    'sentiment' => $this->sentimentForFeedback($item),
                    'submitted_at' => ($item->submitted_at ?: $item->created_at)?->toDateString(),
                ];

                $comments = collect();

                if (filled($item->written_feedback)) {
                    $comments->push([
                        ...$base,
                        'id' => "feedback-{$item->id}",
                        'source' => 'Written feedback',
                        'text' => $item->written_feedback,
                    ]);
                }

                $item->dynamicAnswers
                    ->filter(fn ($answer) => $answer->is_text && filled($answer->answer_text))
                    ->each(fn ($answer) => $comments->push([
                        ...$base,
                        'id' => "answer-{$answer->id}",
                        'source' => $answer->feedbackQuestion?->title ?: 'Dynamic answer',
                        'text' => $answer->answer_text,
                    ]));

                return $comments;
            })
            ->filter(fn (array $comment) => filled($comment['text']) && $comment['workshop_id'])
            ->values();
    }

    private function sentimentForFeedback(ParticipantFeedback $feedback): string
    {
        if (($feedback->rating_overall ?? 0) >= 4) {
            return 'positive';
        }

        if (($feedback->rating_overall ?? 5) <= 2) {
            return 'negative';
        }

        return 'neutral';
    }

    private function sentimentForStatementType(string $type): string
    {
        return $type === 'complaint' ? 'negative' : 'positive';
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $comments
     * @param  Collection<int, int>  $analysisWorkshopIds
     * @return array<int, array<string, mixed>>
     */
    private function workshopsForStatement(Collection $comments, Collection $analysisWorkshopIds): array
    {
        return $comments
            ->groupBy('workshop_id')
            ->map(fn (Collection $items) => [
                'id' => $items->first()['workshop_id'],
                'title' => $items->first()['workshop_title'],
                'date' => $items->first()['workshop_date'],
                'matched_by_nlp' => $analysisWorkshopIds->contains($items->first()['workshop_id']),
                'comments' => $items
                    ->unique('id')
                    ->map(fn (array $comment) => [
                        'id' => $comment['id'],
                        'participant' => $comment['participant'],
                        'source' => $comment['source'],
                        'text' => $comment['text'],
                        'sentiment' => $comment['sentiment'],
                        'rating_overall' => $comment['rating_overall'],
                        'submitted_at' => $comment['submitted_at'],
                    ])
                    ->values()
                    ->all(),
            ])
            ->sortByDesc(fn (array $workshop) => count($workshop['comments']))
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function keywordsForStatement(string $label): array
    {
        $configured = $this->feedbackThemeKeywords()[$label]['keywords'] ?? null;

        if ($configured) {
            return $configured;
        }

        return Str::of($label)
            ->lower()
            ->replaceMatches('/[^a-z0-9\s-]/', ' ')
            ->explode(' ')
            ->map(fn (string $word) => trim($word))
            ->filter(fn (string $word) => mb_strlen($word) >= 4 && ! in_array($word, ['workshop', 'participants', 'participant', 'feedback'], true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, array{label: string, type: string, value: int, source: string, workshop_ids: array<int, int>}>
     */
    private function jsonbAnalysisStatements(): Collection
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return $this->postgresJsonbAnalysisStatements();
        }

        return LlmAnalysis::query()
            ->where('source_type', 'workshop')
            ->get(['source_id', 'result_json', 'themes_json', 'problems_json', 'positive_points_json'])
            ->flatMap(fn (LlmAnalysis $analysis) => $this->analysisStatementRows($analysis))
            ->groupBy(fn (array $item) => mb_strtolower($item['type'].'|'.$item['label']))
            ->map(fn (Collection $items) => [
                'label' => $items->first()['label'],
                'type' => $items->first()['type'],
                'value' => $items->count(),
                'source' => 'nlp_jsonb',
                'workshop_ids' => $items->pluck('workshop_id')->unique()->values()->all(),
            ])
            ->values();
    }

    /**
     * @return Collection<int, array{label: string, type: string, value: int, source: string, workshop_ids: array<int, int>}>
     */
    private function postgresJsonbAnalysisStatements(): Collection
    {
        $sql = <<<'SQL'
            with statement_rows as (
                select source_id as workshop_id, 'strength' as type, jsonb_array_elements_text(
                    case when jsonb_typeof(coalesce(result_json->'positive_points', result_json->'positives', result_json->'helpful_points', result_json->'strengths')) = 'array'
                        then coalesce(result_json->'positive_points', result_json->'positives', result_json->'helpful_points', result_json->'strengths')
                        else '[]'::jsonb
                    end
                ) as label
                from llm_analyses
                where source_type = 'workshop' and result_json is not null

                union all

                select source_id as workshop_id, 'complaint' as type, jsonb_array_elements_text(
                    case when jsonb_typeof(result_json->'problems') = 'array'
                        then result_json->'problems'
                        else '[]'::jsonb
                    end
                ) as label
                from llm_analyses
                where source_type = 'workshop' and result_json is not null

                union all

                select source_id as workshop_id, 'theme' as type, jsonb_array_elements_text(
                    case when jsonb_typeof(result_json->'themes') = 'array'
                        then result_json->'themes'
                        else '[]'::jsonb
                    end
                ) as label
                from llm_analyses
                where source_type = 'workshop' and result_json is not null
            )
            select initcap(trim(label)) as label,
                case when type = 'theme' then 'strength' else type end as type,
                count(*)::int as value,
                jsonb_agg(distinct workshop_id) as workshop_ids
            from statement_rows
            where nullif(trim(label), '') is not null
            group by 1, 2
            order by value desc, label asc
        SQL;

        return collect(DB::select($sql))->map(fn (object $row) => [
            'label' => (string) $row->label,
            'type' => (string) $row->type,
            'value' => (int) $row->value,
            'source' => 'nlp_jsonb',
            'workshop_ids' => json_decode((string) $row->workshop_ids, true) ?: [],
        ]);
    }

    /**
     * @return array<int, array{label: string, type: string, workshop_id: int}>
     */
    private function analysisStatementRows(LlmAnalysis $analysis): array
    {
        $result = $analysis->result_json ?: [];
        $rows = [];

        foreach (['positive_points', 'positives', 'helpful_points', 'strengths', 'themes'] as $key) {
            foreach ($this->listValue($result[$key] ?? ($key === 'positive_points' ? $analysis->positive_points_json : null)) as $label) {
                $rows[] = ['label' => $label, 'type' => 'strength', 'workshop_id' => $analysis->source_id];
            }
        }

        foreach ($this->listValue($result['problems'] ?? $analysis->problems_json) as $label) {
            $rows[] = ['label' => $label, 'type' => 'complaint', 'workshop_id' => $analysis->source_id];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function listValue(mixed $value): array
    {
        return collect(is_array($value) ? $value : [$value])
            ->filter(fn ($item) => filled($item) && is_scalar($item))
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->values()
            ->all();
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
