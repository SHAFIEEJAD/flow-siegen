<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TopicController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Topics/Index', [
            'topics' => Topic::query()
                ->with('creator:id,name,email')
                ->withCount(['curricula', 'facilitators'])
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Topics/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        Topic::create($this->validatedTopic($request) + [
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.topics.index');
    }

    public function edit(Topic $topic): Response
    {
        return Inertia::render('Admin/Topics/Edit', [
            'topic' => $topic->only(['id', 'title', 'description']),
        ]);
    }

    public function update(Request $request, Topic $topic): RedirectResponse
    {
        $topic->update($this->validatedTopic($request, $topic));

        return redirect()->route('admin.topics.index');
    }

    public function destroy(Topic $topic): RedirectResponse
    {
        $topic->delete();

        return redirect()->route('admin.topics.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTopic(Request $request, ?Topic $topic = null): array
    {
        return $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('topics', 'title')->ignore($topic),
            ],
            'description' => ['nullable', 'string'],
        ]);
    }
}
