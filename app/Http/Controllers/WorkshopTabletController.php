<?php

namespace App\Http\Controllers;

use App\Models\AnswerOption;
use App\Models\FeedbackQuestion;
use App\Models\Participant;
use App\Models\ParticipantFeedback;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\Workshop;
use App\Models\WorkshopLiveSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WorkshopTabletController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('Workshop/Index', [
            'initialState' => $this->statePayload($request),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'highest_education' => ['nullable', 'string', 'max:255'],
            'is_student' => ['nullable', 'boolean'],
            'school_type' => ['nullable', 'string', 'max:255'],
        ]);

        $workshop = $this->currentWorkshop();

        $lookup = filled($validated['email'] ?? null)
            ? ['email' => $validated['email']]
            : ['username' => $validated['username']];

        $participant = Participant::updateOrCreate($lookup, [
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'age' => $validated['age'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'highest_education' => $validated['highest_education'] ?? null,
            'is_student' => $request->boolean('is_student'),
            'school_type' => $validated['school_type'] ?? null,
            'source_workshop_id' => $workshop?->id,
        ]);

        if ($workshop) {
            $participant->workshops()->syncWithoutDetaching([
                $workshop->id => ['attendance_status' => 'registered'],
            ]);

            $this->refreshActualParticipantCount($workshop);
        }

        $request->session()->put('workshop_participant_id', $participant->id);

        return response()->json($this->statePayload($request));
    }

    public function status(Request $request): JsonResponse
    {
        return response()->json($this->statePayload($request));
    }

    public function saveAnswer(Request $request): JsonResponse
    {
        $participant = $this->sessionParticipant($request);
        abort_unless($participant, 403);

        $workshop = $this->currentWorkshop();
        abort_unless($workshop, 404);

        $liveSession = $workshop->liveSession;
        abort_unless($liveSession?->status === WorkshopLiveSession::STATUS_QUIZ_ACTIVE && $liveSession->active_quiz_id, 409);

        $validated = $request->validate([
            'question_id' => ['required', 'exists:questions,id'],
            'answer_option_id' => ['nullable', 'exists:answer_options,id'],
            'answer_option_ids' => ['array'],
            'answer_option_ids.*' => ['exists:answer_options,id'],
            'answer_text' => ['nullable', 'string'],
        ]);

        $question = Question::query()
            ->where('quiz_id', $liveSession->active_quiz_id)
            ->findOrFail($validated['question_id']);

        $attempt = QuizAttempt::firstOrCreate([
            'quiz_id' => $liveSession->active_quiz_id,
            'participant_id' => $participant->id,
            'workshop_id' => $workshop->id,
        ], [
            'started_at' => now(),
        ]);

        DB::transaction(function () use ($attempt, $question, $validated) {
            $attempt->participantAnswers()
                ->where('question_id', $question->id)
                ->delete();

            if ($question->question_type === 'multiple_choice') {
                $selectedIds = collect($validated['answer_option_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
                $correctIds = $question->answerOptions()->where('is_correct', true)->pluck('id')->sort()->values();
                $isFullyCorrect = $selectedIds->sort()->values()->all() === $correctIds->all();

                $selectedIds->each(fn (int $optionId) => $attempt->participantAnswers()->create([
                    'question_id' => $question->id,
                    'answer_option_id' => $optionId,
                    'is_correct' => $isFullyCorrect,
                    'points_awarded' => $isFullyCorrect ? $question->points : 0,
                ]));

                return;
            }

            $answerOptionId = $validated['answer_option_id'] ?? null;
            $answerOption = $answerOptionId ? AnswerOption::find($answerOptionId) : null;

            $attempt->participantAnswers()->create([
                'question_id' => $question->id,
                'answer_option_id' => $answerOption?->id,
                'answer_text' => $validated['answer_text'] ?? null,
                'is_correct' => $answerOption ? $answerOption->is_correct : null,
                'points_awarded' => $answerOption?->is_correct ? $question->points : null,
            ]);
        });

        return response()->json($this->statePayload($request));
    }

    public function completeQuiz(Request $request): JsonResponse
    {
        $participant = $this->sessionParticipant($request);
        abort_unless($participant, 403);

        $workshop = $this->currentWorkshop();
        abort_unless($workshop?->liveSession?->active_quiz_id, 404);

        $attempt = QuizAttempt::query()
            ->where('quiz_id', $workshop->liveSession->active_quiz_id)
            ->where('participant_id', $participant->id)
            ->where('workshop_id', $workshop->id)
            ->firstOrFail();

        $attempt->update([
            'submitted_at' => now(),
            'score' => $attempt->participantAnswers()->sum('points_awarded'),
        ]);

        return response()->json($this->statePayload($request));
    }

    public function saveFeedbackAnswer(Request $request): JsonResponse
    {
        $participant = $this->sessionParticipant($request);
        abort_unless($participant, 403);

        $workshop = $this->currentWorkshop();
        abort_unless($workshop?->liveSession?->is_feedback_open, 409);

        $validated = $request->validate([
            'feedback_question_id' => ['required', 'exists:feedback_questions,id'],
            'answer_boolean' => ['nullable', 'boolean'],
            'answer_numeric' => ['nullable', 'integer'],
            'answer_text' => ['nullable', 'string'],
        ]);

        $question = FeedbackQuestion::query()
            ->whereHas('workshops', fn ($query) => $query->whereKey($workshop->id))
            ->findOrFail($validated['feedback_question_id']);

        $feedback = ParticipantFeedback::firstOrCreate([
            'workshop_id' => $workshop->id,
            'participant_id' => $participant->id,
        ], [
            'is_dynamic' => true,
        ]);

        $feedback->dynamicAnswers()->updateOrCreate([
            'fb_question_id' => $question->id,
        ], [
            'is_boolean' => $question->is_boolean,
            'is_range' => $question->is_range,
            'is_text' => $question->is_text,
            'answer_boolean' => array_key_exists('answer_boolean', $validated) ? $request->boolean('answer_boolean') : null,
            'answer_numeric' => $validated['answer_numeric'] ?? null,
            'answer_text' => $validated['answer_text'] ?? null,
        ]);

        $workshop->update([
            'received_feedback_count' => ParticipantFeedback::query()->where('workshop_id', $workshop->id)->count(),
        ]);

        return response()->json($this->statePayload($request));
    }

    public function saveStaticFeedback(Request $request): JsonResponse
    {
        $participant = $this->sessionParticipant($request);
        abort_unless($participant, 403);

        $workshop = $this->currentWorkshop();
        abort_unless($workshop?->liveSession?->is_feedback_open, 409);

        $validated = $request->validate([
            'rating_overall' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_clarity' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_fun' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_pacing' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_difficulty' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_facilitator' => ['nullable', 'integer', 'min:1', 'max:5'],
            'written_feedback' => ['nullable', 'string'],
        ]);

        ParticipantFeedback::updateOrCreate([
            'workshop_id' => $workshop->id,
            'participant_id' => $participant->id,
        ], [
            ...$validated,
            'is_dynamic' => $workshop->feedbackQuestions()->exists(),
        ]);

        $workshop->update([
            'received_feedback_count' => ParticipantFeedback::query()->where('workshop_id', $workshop->id)->count(),
        ]);

        return response()->json($this->statePayload($request));
    }

    public function submitFeedback(Request $request): JsonResponse
    {
        $participant = $this->sessionParticipant($request);
        abort_unless($participant, 403);

        $validated = $request->validate([
            'workshop_id' => ['required', 'exists:workshops,id'],
            'rating_overall' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_clarity' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_fun' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_pacing' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_difficulty' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rating_facilitator' => ['nullable', 'integer', 'min:1', 'max:5'],
            'written_feedback' => ['nullable', 'string'],
            'dynamic_answers' => ['array'],
            'dynamic_answers.*.feedback_question_id' => ['required', 'exists:feedback_questions,id'],
            'dynamic_answers.*.answer_boolean' => ['nullable', 'boolean'],
            'dynamic_answers.*.answer_numeric' => ['nullable', 'integer'],
            'dynamic_answers.*.answer_text' => ['nullable', 'string'],
        ]);

        $workshop = Workshop::query()->findOrFail($validated['workshop_id']);

        DB::transaction(function () use ($participant, $workshop, $validated) {
            $feedback = ParticipantFeedback::updateOrCreate([
                'workshop_id' => $workshop->id,
                'participant_id' => $participant->id,
            ], [
                'is_dynamic' => $workshop->feedbackQuestions()->exists(),
                'rating_overall' => $validated['rating_overall'] ?? null,
                'rating_clarity' => $validated['rating_clarity'] ?? null,
                'rating_fun' => $validated['rating_fun'] ?? null,
                'rating_pacing' => $validated['rating_pacing'] ?? null,
                'rating_difficulty' => $validated['rating_difficulty'] ?? null,
                'rating_facilitator' => $validated['rating_facilitator'] ?? null,
                'written_feedback' => $validated['written_feedback'] ?? null,
                'submitted_at' => now(),
            ]);

            collect($validated['dynamic_answers'] ?? [])->each(function (array $answer) use ($feedback, $workshop) {
                $question = FeedbackQuestion::query()
                    ->whereHas('workshops', fn ($query) => $query->whereKey($workshop->id))
                    ->find($answer['feedback_question_id']);

                if (! $question) {
                    return;
                }

                $feedback->dynamicAnswers()->updateOrCreate([
                    'fb_question_id' => $question->id,
                ], [
                    'is_boolean' => $question->is_boolean,
                    'is_range' => $question->is_range,
                    'is_text' => $question->is_text,
                    'answer_boolean' => array_key_exists('answer_boolean', $answer) ? (bool) $answer['answer_boolean'] : null,
                    'answer_numeric' => $answer['answer_numeric'] ?? null,
                    'answer_text' => $answer['answer_text'] ?? null,
                ]);
            });
        });

        $workshop->update([
            'received_feedback_count' => ParticipantFeedback::query()->where('workshop_id', $workshop->id)->count(),
        ]);

        return response()->json($this->statePayload($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function statePayload(Request $request): array
    {
        $workshop = $this->currentWorkshop();
        $participant = $this->sessionParticipant($request);

        if (! $workshop) {
            return [
                'participant' => $participant,
                'workshop' => null,
                'liveSession' => null,
                'activeQuiz' => null,
                'attempt' => null,
                'feedbackQuestions' => [],
                'feedbackAnswers' => [],
            ];
        }

        $workshop->load([
            'liveSession.activeQuiz.questions.answerOptions',
            'feedbackQuestions',
        ]);

        $attempt = null;
        $feedback = null;
        $feedbackAnswers = [];

        if ($participant && $workshop->liveSession?->active_quiz_id) {
            $attempt = QuizAttempt::query()
                ->with('participantAnswers')
                ->where('quiz_id', $workshop->liveSession->active_quiz_id)
                ->where('participant_id', $participant->id)
                ->where('workshop_id', $workshop->id)
                ->first();
        }

        if ($participant) {
            $feedback = ParticipantFeedback::query()
                ->with('dynamicAnswers')
                ->where('workshop_id', $workshop->id)
                ->where('participant_id', $participant->id)
                ->first();

            $feedbackAnswers = $feedback?->dynamicAnswers->keyBy('fb_question_id')->toArray() ?? [];
        }

        return [
            'participant' => $participant?->only(['id', 'username', 'email', 'age', 'occupation', 'highest_education', 'is_student', 'school_type']),
            'workshop' => $workshop->only(['id', 'title', 'description', 'workshop_date', 'workshop_location', 'is_dynamic_feedback']),
            'liveSession' => $workshop->liveSession,
            'activeQuiz' => $workshop->liveSession?->activeQuiz,
            'attempt' => $attempt,
            'feedback' => $feedback,
            'feedbackQuestions' => $workshop->liveSession?->is_feedback_open ? $workshop->feedbackQuestions : [],
            'feedbackAnswers' => $feedbackAnswers,
        ];
    }

    private function currentWorkshop(): ?Workshop
    {
        return Workshop::query()
            ->whereHas('liveSession', fn ($query) => $query
                ->where('is_feedback_open', true)
                ->orWhereIn('status', [
                    WorkshopLiveSession::STATUS_QUIZ_ACTIVE,
                    WorkshopLiveSession::STATUS_QUIZ_ENDED,
                ]))
            ->with('liveSession')
            ->latest('updated_at')
            ->first()
            ?: Workshop::query()
                ->with('liveSession')
                ->orderByRaw('workshop_date is null')
                ->orderByDesc('workshop_date')
                ->latest()
                ->first();
    }

    private function sessionParticipant(Request $request): ?Participant
    {
        $participantId = $request->session()->get('workshop_participant_id');

        return $participantId ? Participant::find($participantId) : null;
    }

    private function refreshActualParticipantCount(Workshop $workshop): void
    {
        $workshop->update([
            'actual_participants_count' => $workshop->participants()->count(),
        ]);
    }
}
