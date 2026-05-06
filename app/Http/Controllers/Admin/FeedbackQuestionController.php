<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackQuestionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/FeedbackQuestions/Index', [
            'questions' => FeedbackQuestion::query()
                ->with('creator:id,name,email')
                ->withCount(['workshops', 'dynamicAnswers'])
                ->orderBy('title')
                ->get()
                ->map(fn (FeedbackQuestion $question) => $this->questionPayload($question)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/FeedbackQuestions/Create', [
            'questionTypeOptions' => $this->questionTypeOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        FeedbackQuestion::create($this->validatedQuestion($request) + [
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.feedback-questions.index');
    }

    public function edit(FeedbackQuestion $feedbackQuestion): Response
    {
        return Inertia::render('Admin/FeedbackQuestions/Edit', [
            'question' => $this->questionPayload($feedbackQuestion),
            'questionTypeOptions' => $this->questionTypeOptions(),
        ]);
    }

    public function update(Request $request, FeedbackQuestion $feedbackQuestion): RedirectResponse
    {
        $feedbackQuestion->update($this->validatedQuestion($request));

        return redirect()->route('admin.feedback-questions.index');
    }

    public function destroy(FeedbackQuestion $feedbackQuestion): RedirectResponse
    {
        $feedbackQuestion->delete();

        return redirect()->route('admin.feedback-questions.index');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function questionTypeOptions(): array
    {
        return [
            ['value' => 'boolean', 'label' => 'Boolean'],
            ['value' => 'range', 'label' => 'Range'],
            ['value' => 'text', 'label' => 'Text'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedQuestion(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'question_type' => ['required', Rule::in(collect($this->questionTypeOptions())->pluck('value')->all())],
            'range_min' => ['nullable', 'integer', 'required_if:question_type,range'],
            'range_max' => ['nullable', 'integer', 'required_if:question_type,range', 'gt:range_min'],
        ]);

        $questionType = $validated['question_type'];

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'is_boolean' => $questionType === 'boolean',
            'is_range' => $questionType === 'range',
            'is_text' => $questionType === 'text',
            'range_min' => $questionType === 'range' ? $validated['range_min'] : null,
            'range_max' => $questionType === 'range' ? $validated['range_max'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function questionPayload(FeedbackQuestion $question): array
    {
        return [
            ...$question->toArray(),
            'question_type' => $this->questionType($question),
        ];
    }

    private function questionType(FeedbackQuestion $question): string
    {
        if ($question->is_range) {
            return 'range';
        }

        if ($question->is_text) {
            return 'text';
        }

        return 'boolean';
    }
}
