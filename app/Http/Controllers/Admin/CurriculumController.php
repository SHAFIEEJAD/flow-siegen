<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Curriculum;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Curricula/Index', [
            'curricula' => Curriculum::query()
                ->with(['creator:id,name,email', 'topics:id,title'])
                ->withCount(['workshops', 'quizzes'])
                ->orderBy('title')
                ->get()
                ->map(fn (Curriculum $curriculum) => $this->curriculumPayload($curriculum)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Curricula/Create', [
            'topics' => Topic::query()->orderBy('title')->get(['id', 'title']),
            'difficultyOptions' => $this->difficultyOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedCurriculum($request);
        $topicIds = $validated['topic_ids'] ?? [];
        unset($validated['topic_ids'], $validated['file']);

        $validated['is_file_based'] = $request->boolean('is_file_based');
        $validated['is_pre_workshop'] = $request->boolean('is_pre_workshop');
        $validated['is_post_workshop'] = $request->boolean('is_post_workshop');

        if ($validated['is_file_based']) {
            $validated['file_path'] = $request->file('file')?->store('curricula', 'public');
            $validated['material_link'] = null;
        } else {
            $validated['file_path'] = null;
        }

        $curriculum = Curriculum::create([
            ...$validated,
            'created_by' => $request->user()?->id,
        ]);

        $curriculum->topics()->sync($topicIds);

        return redirect()->route('admin.curricula.index');
    }

    public function edit(Curriculum $curriculum): Response
    {
        return Inertia::render('Admin/Curricula/Edit', [
            'curriculum' => [
                ...$this->curriculumPayload($curriculum),
                'topic_ids' => $curriculum->topics()->pluck('topics.id')->all(),
            ],
            'topics' => Topic::query()->orderBy('title')->get(['id', 'title']),
            'difficultyOptions' => $this->difficultyOptions(),
        ]);
    }

    public function update(Request $request, Curriculum $curriculum): RedirectResponse
    {
        $validated = $this->validatedCurriculum($request, $curriculum);
        $topicIds = $validated['topic_ids'] ?? [];
        unset($validated['topic_ids'], $validated['file']);

        $validated['is_file_based'] = $request->boolean('is_file_based');
        $validated['is_pre_workshop'] = $request->boolean('is_pre_workshop');
        $validated['is_post_workshop'] = $request->boolean('is_post_workshop');

        if ($validated['is_file_based']) {
            if ($request->hasFile('file')) {
                $this->deleteCurriculumFile($curriculum);
                $validated['file_path'] = $request->file('file')->store('curricula', 'public');
            }

            $validated['material_link'] = null;
        } else {
            $this->deleteCurriculumFile($curriculum);
            $validated['file_path'] = null;
        }

        $curriculum->update($validated);
        $curriculum->topics()->sync($topicIds);

        return redirect()->route('admin.curricula.index');
    }

    public function destroy(Curriculum $curriculum): RedirectResponse
    {
        $this->deleteCurriculumFile($curriculum);
        $curriculum->delete();

        return redirect()->route('admin.curricula.index');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function difficultyOptions(): array
    {
        return [
            ['value' => 'beginner', 'label' => 'Beginner'],
            ['value' => 'intermediate', 'label' => 'Intermediate'],
            ['value' => 'advanced', 'label' => 'Advanced'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedCurriculum(Request $request, ?Curriculum $curriculum = null): array
    {
        $isFileBased = $request->boolean('is_file_based');

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_age_min' => ['nullable', 'integer', 'min:0', 'max:120'],
            'target_age_max' => ['nullable', 'integer', 'min:0', 'max:120', 'gte:target_age_min'],
            'material_type' => ['nullable', 'string', 'max:255'],
            'material_link' => [$isFileBased ? 'nullable' : 'required', 'nullable', 'url', 'max:2048'],
            'file' => [$isFileBased && ! $curriculum?->file_path ? 'required' : 'nullable', 'file', 'max:51200'],
            'is_file_based' => ['nullable', 'boolean'],
            'difficulty_level' => ['nullable', 'string', 'max:255'],
            'estimated_duration' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_pre_workshop' => ['nullable', 'boolean'],
            'is_post_workshop' => ['nullable', 'boolean'],
            'version' => ['required', 'string', 'max:255'],
            'topic_ids' => ['array'],
            'topic_ids.*' => ['integer', 'exists:topics,id'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function curriculumPayload(Curriculum $curriculum): array
    {
        return [
            ...$curriculum->toArray(),
            'file_url' => $curriculum->file_path ? Storage::disk('public')->url($curriculum->file_path) : null,
            'file_name' => $curriculum->file_path ? basename($curriculum->file_path) : null,
        ];
    }

    private function deleteCurriculumFile(Curriculum $curriculum): void
    {
        if ($curriculum->file_path) {
            Storage::disk('public')->delete($curriculum->file_path);
        }
    }
}
