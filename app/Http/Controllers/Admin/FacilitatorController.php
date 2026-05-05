<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class FacilitatorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Facilitators/Index', [
            'users' => User::query()
                ->with('facilitatorTopics:id,title')
                ->whereIn('type', [User::TYPE_SUPER_ADMIN, User::TYPE_FACILITATOR])
                ->orderBy('name')
                ->get(['id', 'name', 'first_name', 'last_name', 'email', 'phone', 'type', 'experience_level', 'is_active', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Facilitators/Create', [
            'topics' => Topic::query()->orderBy('title')->get(['id', 'title']),
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedUser($request);
        $topicIds = $validated['topic_ids'] ?? [];
        unset($validated['topic_ids']);

        $user = User::create([
            ...$validated,
            'languages' => $this->parseCsv($validated['languages'] ?? null),
            'topics' => null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncFacilitatorTopics($user, $topicIds);

        return redirect()->route('admin.facilitators.index');
    }

    public function edit(User $facilitator): Response
    {
        $this->ensureStaffUser($facilitator);

        return Inertia::render('Admin/Facilitators/Edit', [
            'facilitator' => [
                ...$facilitator->only([
                    'id',
                    'name',
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                    'type',
                    'joining_date',
                    'languages',
                    'experience_level',
                    'is_active',
                ]),
                'topic_ids' => $facilitator->facilitatorTopics()->pluck('topics.id')->all(),
            ],
            'topics' => Topic::query()->orderBy('title')->get(['id', 'title']),
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function update(Request $request, User $facilitator): RedirectResponse
    {
        $this->ensureStaffUser($facilitator);

        $validated = $this->validatedUser($request, $facilitator);
        $topicIds = $validated['topic_ids'] ?? [];
        unset($validated['topic_ids']);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $facilitator->update([
            ...$validated,
            'languages' => $this->parseCsv($validated['languages'] ?? null),
            'topics' => null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncFacilitatorTopics($facilitator, $topicIds);

        return redirect()->route('admin.facilitators.index');
    }

    public function destroy(User $facilitator): RedirectResponse
    {
        $this->ensureStaffUser($facilitator);
        abort_if($facilitator->is(auth()->user()), 403);

        $facilitator->delete();

        return redirect()->route('admin.facilitators.index');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function roleOptions(): array
    {
        return [
            ['value' => User::TYPE_FACILITATOR, 'label' => 'Facilitator'],
            ['value' => User::TYPE_SUPER_ADMIN, 'label' => 'Super admin'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedUser(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in([User::TYPE_SUPER_ADMIN, User::TYPE_FACILITATOR])],
            'joining_date' => ['nullable', 'date'],
            'languages' => ['nullable', 'string', 'max:1000'],
            'experience_level' => ['nullable', 'string', 'max:255'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Rules\Password::defaults()],
            'is_active' => ['nullable', 'boolean'],
            'topic_ids' => ['array'],
            'topic_ids.*' => ['integer', 'exists:topics,id'],
        ]);
    }

    private function syncFacilitatorTopics(User $user, array $topicIds): void
    {
        if (! $user->isFacilitator()) {
            $user->facilitatorTopics()->detach();

            return;
        }

        $user->facilitatorTopics()->sync($topicIds);
    }

    /**
     * @return list<string>|null
     */
    private function parseCsv(?string $value): ?array
    {
        if (blank($value)) {
            return null;
        }

        return collect(explode(',', $value))
            ->map(fn (string $language) => trim($language))
            ->filter()
            ->values()
            ->all();
    }

    private function ensureStaffUser(User $user): void
    {
        abort_unless(in_array($user->type, [User::TYPE_SUPER_ADMIN, User::TYPE_FACILITATOR], true), 404);
    }
}
