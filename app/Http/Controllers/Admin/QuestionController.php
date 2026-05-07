<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    public function create(Quiz $quiz): Response
    {
        return Inertia::render('Admin/Questions/Create', [
            'quiz' => $quiz->load('curriculum:id,title,version'),
            'questionTypeOptions' => $this->questionTypeOptions(),
        ]);
    }

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->questions()->create($this->validatedQuestion($request));

        return redirect()->route('admin.quizzes.show', $quiz);
    }

    public function show(Question $question): Response
    {
        $question->load('quiz.curriculum:id,title,version');

        return Inertia::render('Admin/Questions/Show', [
            'question' => $question,
            'options' => $question->answerOptions()
                ->orderBy('order_index')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function edit(Question $question): Response
    {
        return Inertia::render('Admin/Questions/Edit', [
            'question' => $question->load('quiz.curriculum:id,title,version'),
            'questionTypeOptions' => $this->questionTypeOptions(),
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $question->update($this->validatedQuestion($request));

        return redirect()->route('admin.questions.show', $question);
    }

    public function destroy(Question $question): RedirectResponse
    {
        $quiz = $question->quiz;

        $question->delete();

        return redirect()->route('admin.quizzes.show', $quiz);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function questionTypeOptions(): array
    {
        return [
            ['value' => 'single_choice', 'label' => 'Single choice'],
            ['value' => 'multiple_choice', 'label' => 'Multiple choice'],
            ['value' => 'text', 'label' => 'Text'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedQuestion(Request $request): array
    {
        return $request->validate([
            'question_text' => ['required', 'string'],
            'question_type' => ['required', Rule::in(collect($this->questionTypeOptions())->pluck('value')->all())],
            'points' => ['required', 'numeric', 'min:0'],
            'order_index' => ['required', 'integer', 'min:0'],
        ]);
    }
}
