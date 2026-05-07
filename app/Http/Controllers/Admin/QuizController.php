<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Curriculum;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Quizzes/Index', [
            'quizzes' => Quiz::query()
                ->with('curriculum:id,title,version')
                ->withCount('questions')
                ->latest()
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Quizzes/Create', [
            'curricula' => $this->curriculumOptions(),
            'quizTypeOptions' => $this->quizTypeOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $quiz = Quiz::create($this->validatedQuiz($request) + [
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.quizzes.show', $quiz);
    }

    public function show(Quiz $quiz): Response
    {
        $quiz->load('curriculum:id,title,version');

        return Inertia::render('Admin/Quizzes/Show', [
            'quiz' => $quiz,
            'questions' => $quiz->questions()
                ->withCount('answerOptions')
                ->orderBy('order_index')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function edit(Quiz $quiz): Response
    {
        return Inertia::render('Admin/Quizzes/Edit', [
            'quiz' => $quiz,
            'curricula' => $this->curriculumOptions(),
            'quizTypeOptions' => $this->quizTypeOptions(),
        ]);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->update($this->validatedQuiz($request));

        return redirect()->route('admin.quizzes.show', $quiz);
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $quiz->delete();

        return redirect()->route('admin.quizzes.index');
    }

    /**
     * @return array<int, array{id: int, title: string, version: string|null}>
     */
    private function curriculumOptions(): array
    {
        return Curriculum::query()
            ->orderBy('title')
            ->get(['id', 'title', 'version'])
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function quizTypeOptions(): array
    {
        return [
            ['value' => 'pre', 'label' => 'Pre-workshop'],
            ['value' => 'post', 'label' => 'Post-workshop'],
            ['value' => 'practice', 'label' => 'Practice'],
            ['value' => 'assessment', 'label' => 'Assessment'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedQuiz(Request $request): array
    {
        return $request->validate([
            'curriculum_id' => ['required', 'integer', 'exists:curricula,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quiz_type' => ['nullable', Rule::in(collect($this->quizTypeOptions())->pluck('value')->all())],
            'min_score' => ['nullable', 'numeric', 'min:0'],
            'max_score' => ['nullable', 'numeric', 'min:0', 'gte:min_score'],
        ]);
    }
}
