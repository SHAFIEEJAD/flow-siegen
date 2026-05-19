<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Curriculum;
use App\Models\LlmAnalysis;
use App\Models\ParticipantFeedback;
use App\Models\Topic;
use App\Models\User;
use App\Models\Workshop;
use App\Services\WorkshopSummaryNlpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ReportController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Reports/Index', [
            'reports' => [
                'facilitators' => $this->facilitatorRows(),
                'topics' => $this->topicRows(),
                'curricula' => $this->curriculumRows(),
            ],
        ]);
    }

    public function facilitatorSummary(Request $request, User $facilitator, WorkshopSummaryNlpService $summaryService): JsonResponse
    {
        abort_unless($facilitator->type === User::TYPE_FACILITATOR, 404);

        try {
            if ($request->boolean('force')) {
                $this->forgetSavedSummary('facilitator', $facilitator->id);
            }

            return response()->json($summaryService->analyzeFacilitator($facilitator));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }
    }

    public function topicSummary(Request $request, Topic $topic, WorkshopSummaryNlpService $summaryService): JsonResponse
    {
        try {
            if ($request->boolean('force')) {
                $this->forgetSavedSummary('topic', $topic->id);
            }

            return response()->json($summaryService->analyzeTopic($topic));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }
    }

    public function curriculumSummary(Request $request, Curriculum $curriculum, WorkshopSummaryNlpService $summaryService): JsonResponse
    {
        try {
            if ($request->boolean('force')) {
                $this->forgetSavedSummary('curriculum', $curriculum->id);
            }

            return response()->json($summaryService->analyzeCurriculum($curriculum));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }
    }

    private function forgetSavedSummary(string $sourceType, int $sourceId): void
    {
        LlmAnalysis::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->delete();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function facilitatorRows(): Collection
    {
        return User::query()
            ->where('type', User::TYPE_FACILITATOR)
            ->with([
                'facilitatedWorkshops' => fn ($query) => $query
                    ->withCount('participants')
                    ->with(['participantFeedback', 'llmAnalyses'])
                    ->orderByDesc('workshop_date')
                    ->orderByDesc('id'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (User $facilitator) {
                $workshops = $facilitator->facilitatedWorkshops;
                $feedback = $this->feedbackForWorkshops($workshops);

                return [
                    'id' => $facilitator->id,
                    'name' => $facilitator->name,
                    'email' => $facilitator->email,
                    'workshops_count' => $workshops->count(),
                    'finished_workshops_count' => $workshops->where('status', Workshop::STATUS_FINISHED)->count(),
                    'feedback_count' => $feedback->count(),
                    'facilitator_rating' => $this->averageRating($feedback, 'rating_facilitator'),
                    'workshop_rating' => $this->averageRating($feedback, 'rating_overall'),
                    'summary_saved' => LlmAnalysis::query()
                        ->where('source_type', 'facilitator')
                        ->where('source_id', $facilitator->id)
                        ->exists(),
                    'workshops' => $this->workshopRows($workshops),
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['workshops_count'], $row['feedback_count']])
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function topicRows(): Collection
    {
        return Topic::query()
            ->with([
                'workshops' => fn ($query) => $query
                    ->withCount('participants')
                    ->with(['participantFeedback', 'llmAnalyses'])
                    ->orderByDesc('workshop_date')
                    ->orderByDesc('id'),
                'curricula:id',
                'facilitators:id',
            ])
            ->orderBy('title')
            ->get()
            ->map(function (Topic $topic) {
                $workshops = $topic->workshops;
                $feedback = $this->feedbackForWorkshops($workshops);

                return [
                    'id' => $topic->id,
                    'title' => $topic->title,
                    'workshops_count' => $workshops->count(),
                    'finished_workshops_count' => $workshops->where('status', Workshop::STATUS_FINISHED)->count(),
                    'curricula_count' => $topic->curricula->count(),
                    'facilitators_count' => $topic->facilitators->count(),
                    'feedback_count' => $feedback->count(),
                    'participants_count' => $this->participantTotal($workshops),
                    'workshop_rating' => $this->averageRating($feedback, 'rating_overall'),
                    'summary_saved' => LlmAnalysis::query()
                        ->where('source_type', 'topic')
                        ->where('source_id', $topic->id)
                        ->exists(),
                    'workshops' => $this->workshopRows($workshops),
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['workshops_count'], $row['participants_count']])
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function curriculumRows(): Collection
    {
        return Curriculum::query()
            ->with([
                'workshops' => fn ($query) => $query
                    ->withCount('participants')
                    ->with(['participantFeedback', 'llmAnalyses'])
                    ->orderByDesc('workshop_date')
                    ->orderByDesc('id'),
                'topics:id,title',
                'quizzes.attempts',
            ])
            ->orderBy('title')
            ->get()
            ->map(function (Curriculum $curriculum) {
                $workshops = $curriculum->workshops;
                $feedback = $this->feedbackForWorkshops($workshops);
                $quizScores = $curriculum->quizzes
                    ->flatMap(fn ($quiz) => $quiz->attempts
                        ->filter(fn ($attempt) => $attempt->score !== null && (float) $quiz->max_score > 0)
                        ->map(fn ($attempt) => ((float) $attempt->score / (float) $quiz->max_score) * 100));

                return [
                    'id' => $curriculum->id,
                    'title' => $curriculum->title,
                    'version' => $curriculum->version,
                    'topics' => $curriculum->topics->pluck('title')->values(),
                    'workshops_count' => $workshops->count(),
                    'finished_workshops_count' => $workshops->where('status', Workshop::STATUS_FINISHED)->count(),
                    'feedback_count' => $feedback->count(),
                    'quizzes_count' => $curriculum->quizzes->count(),
                    'quiz_attempts_count' => $quizScores->count(),
                    'workshop_rating' => $this->averageRating($feedback, 'rating_overall'),
                    'average_quiz_score' => $this->averageQuizScore($quizScores),
                    'summary_saved' => LlmAnalysis::query()
                        ->where('source_type', 'curriculum')
                        ->where('source_id', $curriculum->id)
                        ->exists(),
                    'workshops' => $this->workshopRows($workshops),
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['workshops_count'], $row['feedback_count']])
            ->values();
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @return Collection<int, ParticipantFeedback>
     */
    private function feedbackForWorkshops(Collection $workshops): Collection
    {
        return $workshops
            ->flatMap->participantFeedback
            ->unique('id')
            ->values();
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @return Collection<int, array<string, mixed>>
     */
    private function workshopRows(Collection $workshops): Collection
    {
        return $workshops
            ->map(fn (Workshop $workshop) => [
                'id' => $workshop->id,
                'title' => $workshop->title,
                'status' => $workshop->status,
                'workshop_date' => $workshop->workshop_date?->toDateString(),
                'participants_count' => (int) ($workshop->actual_participants_count ?: $workshop->participants_count ?: 0),
                'feedback_count' => $workshop->participantFeedback->count(),
                'summary_saved' => $workshop->llmAnalyses->isNotEmpty(),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     */
    private function participantTotal(Collection $workshops): int
    {
        return $workshops->sum(fn (Workshop $workshop) => (int) ($workshop->actual_participants_count ?: $workshop->participants_count ?: 0));
    }

    /**
     * @param  Collection<int, ParticipantFeedback>  $feedback
     */
    private function averageRating(Collection $feedback, string $field): ?float
    {
        $average = $feedback
            ->whereNotNull($field)
            ->avg($field);

        return $average === null ? null : round($average, 1);
    }

    private function averageQuizScore(Collection $quizScores): ?float
    {
        if ($quizScores->isEmpty()) {
            return null;
        }

        return round($quizScores->avg());
    }
}
