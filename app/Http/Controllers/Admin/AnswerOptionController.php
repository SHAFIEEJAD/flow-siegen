<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnswerOption;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnswerOptionController extends Controller
{
    public function create(Question $question): Response
    {
        return Inertia::render('Admin/AnswerOptions/Create', [
            'question' => $question->load('quiz.curriculum:id,title,version'),
        ]);
    }

    public function store(Request $request, Question $question): RedirectResponse
    {
        $question->answerOptions()->create($this->validatedAnswerOption($request));

        return redirect()->route('admin.questions.show', $question);
    }

    public function edit(AnswerOption $answerOption): Response
    {
        return Inertia::render('Admin/AnswerOptions/Edit', [
            'option' => $answerOption->load('question.quiz.curriculum:id,title,version'),
        ]);
    }

    public function update(Request $request, AnswerOption $answerOption): RedirectResponse
    {
        $answerOption->update($this->validatedAnswerOption($request));

        return redirect()->route('admin.questions.show', $answerOption->question);
    }

    public function destroy(AnswerOption $answerOption): RedirectResponse
    {
        $question = $answerOption->question;

        $answerOption->delete();

        return redirect()->route('admin.questions.show', $question);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedAnswerOption(Request $request): array
    {
        $validated = $request->validate([
            'option_text' => ['required', 'string'],
            'is_correct' => ['nullable', 'boolean'],
            'order_index' => ['required', 'integer', 'min:0'],
        ]);

        $validated['is_correct'] = $request->boolean('is_correct');

        return $validated;
    }
}
