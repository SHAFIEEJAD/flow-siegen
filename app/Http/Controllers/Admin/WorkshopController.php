<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\Curriculum;
use App\Models\Equipment;
use App\Models\FeedbackQuestion;
use App\Models\LlmAnalysis;
use App\Models\Organization;
use App\Models\Quiz;
use App\Models\Topic;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopBadge;
use App\Models\WorkshopLiveSession;
use App\Services\WorkshopSummaryNlpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WorkshopController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Workshops/Index', [
            'workshops' => Workshop::query()
                ->with(['organization:id,name,type', 'creator:id,name,email'])
                ->withCount(['facilitators', 'topics', 'curricula', 'quizzes', 'equipment', 'badges', 'feedbackQuestions', 'participants', 'participantFeedback'])
                ->latest('workshop_date')
                ->latest()
                ->get()
                ->map(fn (Workshop $workshop) => [
                    ...$workshop->toArray(),
                    'received_feedback_count' => $workshop->participant_feedback_count,
                    'workshop_date' => $workshop->workshop_date?->toDateString(),
                    'starting_time' => $this->timePayload($workshop->starting_time),
                    'ending_time' => $this->timePayload($workshop->ending_time),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Workshops/Create', [
            ...$this->formOptions(),
            'relatedWorkshops' => $this->relatedWorkshopOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedWorkshop($request);

        $workshop = Workshop::create($validated['workshop'] + [
            'created_by' => $request->user()?->id,
        ]);

        $this->syncRelations($workshop, $validated, $request->user());

        return redirect()->route('admin.workshops.index');
    }

    public function edit(Workshop $workshop): Response
    {
        $workshop->load(['facilitators', 'topics', 'curricula', 'quizzes', 'equipment', 'badges', 'feedbackQuestions', 'liveSession.activeQuiz'])
            ->loadCount(['participants', 'participantFeedback']);

        return Inertia::render('Admin/Workshops/Edit', [
            ...$this->formOptions(),
            'relatedWorkshops' => $this->relatedWorkshopOptions($workshop),
            'workshop' => [
                ...$workshop->only([
                    'id',
                    'organization_id',
                    'group_type_id',
                    'related_workshop_id',
                    'status',
                    'title',
                    'description',
                    'workshop_location',
                    'latitude',
                    'longitude',
                    'is_dynamic_feedback',
                    'expected_participants_count',
                    'actual_participants_count',
                    'indoor_or_outdoor',
                    'power_available',
                    'toilet_available',
                    'wifi_available',
                    'weather_condition',
                    'bus_parking_condition',
                ]),
                'workshop_date' => $workshop->workshop_date?->toDateString(),
                'starting_time' => $this->timePayload($workshop->starting_time),
                'ending_time' => $this->timePayload($workshop->ending_time),
                'received_feedback_count' => $workshop->participant_feedback_count,
                'facilitator_assignments' => $this->facilitatorAssignments($workshop),
                'topic_ids' => $workshop->topics->pluck('id')->all(),
                'curriculum_ids' => $workshop->curricula->pluck('id')->all(),
                'quiz_ids' => $workshop->quizzes->pluck('id')->all(),
                'equipment_ids' => $workshop->equipment->pluck('id')->all(),
                'badge_ids' => $workshop->badges->pluck('id')->all(),
                'feedback_question_ids' => $workshop->feedbackQuestions->pluck('id')->all(),
            ],
            'assignedQuizzes' => $workshop->quizzes()
                ->with('curriculum:id,title,version')
                ->withCount('questions')
                ->orderBy('title')
                ->get(),
            'liveSession' => $workshop->liveSession ?: WorkshopLiveSession::make([
                'workshop_id' => $workshop->id,
                'status' => WorkshopLiveSession::STATUS_WAITING,
                'is_feedback_open' => false,
            ]),
        ]);
    }

    public function update(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $this->validatedWorkshop($request);

        $workshop->update($validated['workshop']);
        $this->syncRelations($workshop, $validated, $request->user());
        $workshop->clearSavedSummary();

        return redirect()->route('admin.workshops.index');
    }

    public function destroy(Workshop $workshop): RedirectResponse
    {
        $workshop->delete();

        return redirect()->route('admin.workshops.index');
    }

    public function summary(Request $request, Workshop $workshop, WorkshopSummaryNlpService $summaryService): JsonResponse
    {
        abort_unless($workshop->status === Workshop::STATUS_FINISHED, 409, 'Workshop summary is available only after the workshop is finished.');

        try {
            if ($request->boolean('force')) {
                $workshop->clearSavedSummary();
            }

            return response()->json($summaryService->analyze($workshop));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }
    }

    public function summaryDetails(Workshop $workshop): JsonResponse
    {
        abort_unless($workshop->status === Workshop::STATUS_FINISHED, 409, 'Workshop details are available only after the workshop is finished.');

        $workshop->load([
            'participantFeedback.participant:id,username,email',
            'participantFeedback.dynamicAnswers.feedbackQuestion:id,title',
            'workshopFacilitators.facilitator:id,name,email',
        ]);

        return response()->json([
            'feedback' => $workshop->participantFeedback
                ->map(fn ($feedback) => [
                    'id' => $feedback->id,
                    'participant' => $feedback->participant?->only(['id', 'username', 'email']),
                    'ratings' => [
                        'overall' => $feedback->rating_overall,
                        'clarity' => $feedback->rating_clarity,
                        'fun' => $feedback->rating_fun,
                        'pacing' => $feedback->rating_pacing,
                        'difficulty' => $feedback->rating_difficulty,
                        'facilitator' => $feedback->rating_facilitator,
                    ],
                    'written_feedback' => $feedback->written_feedback,
                    'submitted_at' => $feedback->submitted_at?->toIso8601String(),
                    'dynamic_answers' => $feedback->dynamicAnswers
                        ->map(fn ($answer) => [
                            'question' => $answer->feedbackQuestion?->title,
                            'answer' => $answer->is_boolean
                                ? ($answer->answer_boolean === null ? null : ($answer->answer_boolean ? 'Yes' : 'No'))
                                : ($answer->is_range ? $answer->answer_numeric : $answer->answer_text),
                        ])
                        ->filter(fn ($answer) => filled($answer['answer']))
                        ->values(),
                ])
                ->values(),
            'reflections' => $workshop->workshopFacilitators
                ->filter(fn ($assignment) => filled($assignment->facilitator_reflection))
                ->map(fn ($assignment) => [
                    'id' => $assignment->id,
                    'facilitator' => $assignment->facilitator?->only(['id', 'name', 'email']),
                    'role_in_workshop' => $assignment->role_in_workshop,
                    'reflection' => $assignment->facilitator_reflection,
                ])
                ->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'organizations' => Organization::query()
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
            'facilitators' => User::query()
                ->where('type', User::TYPE_FACILITATOR)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'topics' => Topic::query()
                ->orderBy('title')
                ->get(['id', 'title']),
            'curricula' => Curriculum::query()
                ->orderBy('title')
                ->get(['id', 'title', 'version', 'difficulty_level']),
            'quizzes' => Quiz::query()
                ->with('curriculum:id,title,version')
                ->withCount('questions')
                ->orderBy('title')
                ->get(['id', 'curriculum_id', 'title', 'quiz_type']),
            'equipment' => Equipment::query()
                ->orderBy('name')
                ->get(['id', 'name', 'type', 'status']),
            'badges' => Badge::query()
                ->where('is_workshop_badge', true)
                ->orderBy('title')
                ->get(['id', 'title', 'points']),
            'feedbackQuestions' => FeedbackQuestion::query()
                ->orderBy('title')
                ->get()
                ->map(fn (FeedbackQuestion $question) => [
                    'id' => $question->id,
                    'title' => $question->title,
                    'question_type' => $this->feedbackQuestionType($question),
                ]),
            'locationOptions' => $this->locationOptions(),
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Workshop>
     */
    private function relatedWorkshopOptions(?Workshop $currentWorkshop = null)
    {
        return Workshop::query()
            ->when($currentWorkshop, fn ($query) => $query->whereKeyNot($currentWorkshop->id))
            ->orderByDesc('workshop_date')
            ->orderBy('title')
            ->get(['id', 'title', 'workshop_date'])
            ->map(fn (Workshop $workshop) => [
                'id' => $workshop->id,
                'title' => $workshop->title,
                'workshop_date' => $workshop->workshop_date?->toDateString(),
            ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function locationOptions(): array
    {
        return [
            ['value' => 'indoor', 'label' => 'Indoor'],
            ['value' => 'outdoor', 'label' => 'Outdoor'],
            ['value' => 'hybrid', 'label' => 'Indoor and outdoor'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedWorkshop(Request $request): array
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'group_type_id' => ['nullable', 'integer'],
            'related_workshop_id' => ['nullable', 'exists:workshops,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'workshop_location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'workshop_date' => ['nullable', 'date'],
            'starting_time' => ['nullable', 'date_format:H:i'],
            'ending_time' => ['nullable', 'date_format:H:i', 'after:starting_time'],
            'is_dynamic_feedback' => ['boolean'],
            'expected_participants_count' => ['nullable', 'integer', 'min:0'],
            'actual_participants_count' => ['nullable', 'integer', 'min:0'],
            'indoor_or_outdoor' => ['nullable', Rule::in(collect($this->locationOptions())->pluck('value')->all())],
            'power_available' => ['boolean'],
            'toilet_available' => ['boolean'],
            'wifi_available' => ['boolean'],
            'weather_condition' => ['nullable', 'string', 'max:255'],
            'bus_parking_condition' => ['nullable', 'string'],
            'facilitator_assignments' => ['array'],
            'facilitator_assignments.*.facilitator_id' => ['required', 'exists:users,id'],
            'facilitator_assignments.*.selected' => ['boolean'],
            'facilitator_assignments.*.role_in_workshop' => ['nullable', 'string', 'max:255'],
            'facilitator_assignments.*.facilitator_reflection' => ['nullable', 'string'],
            'topic_ids' => ['array'],
            'topic_ids.*' => ['exists:topics,id'],
            'curriculum_ids' => ['array'],
            'curriculum_ids.*' => ['exists:curricula,id'],
            'quiz_ids' => ['array'],
            'quiz_ids.*' => ['exists:quizzes,id'],
            'equipment_ids' => ['array'],
            'equipment_ids.*' => ['exists:equipment,id'],
            'badge_ids' => ['array'],
            'badge_ids.*' => ['exists:badges,id'],
            'feedback_question_ids' => ['array'],
            'feedback_question_ids.*' => ['exists:feedback_questions,id'],
        ]);

        return [
            'workshop' => collect($validated)->only([
                'organization_id',
                'group_type_id',
                'related_workshop_id',
                'title',
                'description',
                'workshop_location',
                'latitude',
                'longitude',
                'workshop_date',
                'starting_time',
                'ending_time',
                'is_dynamic_feedback',
                'expected_participants_count',
                'actual_participants_count',
                'indoor_or_outdoor',
                'power_available',
                'toilet_available',
                'wifi_available',
                'weather_condition',
                'bus_parking_condition',
            ])->all(),
            'facilitator_assignments' => $validated['facilitator_assignments'] ?? [],
            'topic_ids' => $validated['topic_ids'] ?? [],
            'curriculum_ids' => $validated['curriculum_ids'] ?? [],
            'quiz_ids' => $validated['quiz_ids'] ?? [],
            'equipment_ids' => $validated['equipment_ids'] ?? [],
            'badge_ids' => $validated['badge_ids'] ?? [],
            'feedback_question_ids' => ($validated['is_dynamic_feedback'] ?? false) ? ($validated['feedback_question_ids'] ?? []) : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRelations(Workshop $workshop, array $validated, ?User $user): void
    {
        $previousFacilitatorIds = $workshop->facilitators()
            ->pluck('users.id');
        $previousTopicIds = $workshop->topics()
            ->pluck('topics.id');
        $previousCurriculumIds = $workshop->curricula()
            ->pluck('curricula.id');
        $existingReflections = $workshop->facilitators()
            ->get()
            ->mapWithKeys(fn (User $facilitator) => [
                $facilitator->id => $facilitator->pivot?->facilitator_reflection,
            ]);

        $facilitatorSyncPayload = collect($validated['facilitator_assignments'])
            ->filter(fn (array $assignment) => (bool) ($assignment['selected'] ?? false))
            ->mapWithKeys(fn (array $assignment) => [
                $assignment['facilitator_id'] => [
                    'role_in_workshop' => $assignment['role_in_workshop'] ?? null,
                    'facilitator_reflection' => $this->canEditFacilitatorReflection($user, (int) $assignment['facilitator_id'])
                        ? ($assignment['facilitator_reflection'] ?? null)
                        : $existingReflections->get((int) $assignment['facilitator_id']),
                ],
            ]);

        $workshop->facilitators()->sync(
            $facilitatorSyncPayload->all()
        );
        $this->clearFacilitatorSummariesWhenAssignmentsChange($previousFacilitatorIds, $facilitatorSyncPayload->keys());

        $workshop->topics()->sync($validated['topic_ids']);
        $workshop->curricula()->sync($validated['curriculum_ids']);
        $this->clearReportSummariesWhenAssignmentsChange('topic', $previousTopicIds, $validated['topic_ids']);
        $this->clearReportSummariesWhenAssignmentsChange('curriculum', $previousCurriculumIds, $validated['curriculum_ids']);
        $workshop->quizzes()->sync($validated['quiz_ids']);
        $workshop->equipment()->sync($validated['equipment_ids']);
        $workshop->feedbackQuestions()->sync($validated['feedback_question_ids']);
        $this->syncBadges($workshop, $validated['badge_ids']);
    }

    private function clearFacilitatorSummariesWhenAssignmentsChange($previousFacilitatorIds, $currentFacilitatorIds): void
    {
        $previous = collect($previousFacilitatorIds)->map(fn ($id) => (int) $id)->sort()->values();
        $current = collect($currentFacilitatorIds)->map(fn ($id) => (int) $id)->sort()->values();

        if ($previous->all() === $current->all()) {
            return;
        }

        $affectedFacilitatorIds = $previous
            ->merge($current)
            ->unique()
            ->values();

        if ($affectedFacilitatorIds->isEmpty()) {
            return;
        }

        LlmAnalysis::query()
            ->where('source_type', 'facilitator')
            ->whereIn('source_id', $affectedFacilitatorIds)
            ->delete();
    }

    private function clearReportSummariesWhenAssignmentsChange(string $sourceType, $previousIds, $currentIds): void
    {
        $previous = collect($previousIds)->map(fn ($id) => (int) $id)->sort()->values();
        $current = collect($currentIds)->map(fn ($id) => (int) $id)->sort()->values();

        if ($previous->all() === $current->all()) {
            return;
        }

        $affectedIds = $previous
            ->merge($current)
            ->unique()
            ->values();

        if ($affectedIds->isEmpty()) {
            return;
        }

        LlmAnalysis::query()
            ->where('source_type', $sourceType)
            ->whereIn('source_id', $affectedIds)
            ->delete();
    }

    private function canEditFacilitatorReflection(?User $user, int $facilitatorId): bool
    {
        return (bool) ($user?->isSuperAdmin() || (int) $user?->id === $facilitatorId);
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
            ->reject(fn (int|string $badgeId) => $existing->has((int) $badgeId))
            ->each(fn (int|string $badgeId) => WorkshopBadge::create([
                'workshop_id' => $workshop->id,
                'badge_id' => (int) $badgeId,
                'guid' => (string) Str::uuid(),
            ]));
    }

    /**
     * @return list<array{facilitator_id: int, selected: bool, role_in_workshop: ?string, facilitator_reflection: ?string}>
     */
    private function facilitatorAssignments(Workshop $workshop): array
    {
        $assigned = $workshop->facilitators->keyBy('id');

        return User::query()
            ->where('type', User::TYPE_FACILITATOR)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id'])
            ->map(fn (User $facilitator) => [
                'facilitator_id' => $facilitator->id,
                'selected' => $assigned->has($facilitator->id),
                'role_in_workshop' => $assigned->get($facilitator->id)?->pivot?->role_in_workshop,
                'facilitator_reflection' => $assigned->get($facilitator->id)?->pivot?->facilitator_reflection,
            ])
            ->values()
            ->all();
    }

    private function feedbackQuestionType(FeedbackQuestion $question): string
    {
        if ($question->is_range) {
            return 'Range';
        }

        if ($question->is_text) {
            return 'Text';
        }

        return 'Boolean';
    }

    private function timePayload(?string $time): ?string
    {
        return $time ? Str::of($time)->substr(0, 5)->toString() : null;
    }
}
