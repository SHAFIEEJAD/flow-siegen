<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BadgeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Badges/Index', [
            'badges' => Badge::query()
                ->with('creator:id,name,email')
                ->orderBy('title')
                ->get()
                ->map(fn (Badge $badge) => $this->badgePayload($badge)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Badges/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedBadge($request);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('badges', 'public');
        }

        Badge::create([
            ...$validated,
            'created_by' => $request->user()?->id,
            'is_workshop_badge' => $request->boolean('is_workshop_badge'),
        ]);

        return redirect()->route('admin.badges.index');
    }

    public function edit(Badge $badge): Response
    {
        return Inertia::render('Admin/Badges/Edit', [
            'badge' => $this->badgePayload($badge),
        ]);
    }

    public function update(Request $request, Badge $badge): RedirectResponse
    {
        $validated = $this->validatedBadge($request);

        if ($request->hasFile('image')) {
            $this->deleteBadgeImage($badge);
            $validated['image_path'] = $request->file('image')->store('badges', 'public');
        }

        $badge->update([
            ...$validated,
            'is_workshop_badge' => $request->boolean('is_workshop_badge'),
        ]);

        return redirect()->route('admin.badges.index');
    }

    public function destroy(Badge $badge): RedirectResponse
    {
        $this->deleteBadgeImage($badge);
        $badge->delete();

        return redirect()->route('admin.badges.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedBadge(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_workshop_badge' => ['nullable', 'boolean'],
            'points' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function badgePayload(Badge $badge): array
    {
        return [
            ...$badge->only([
                'id',
                'title',
                'description',
                'image_path',
                'is_workshop_badge',
                'points',
                'created_at',
            ]),
            'image_url' => $badge->image_path ? Storage::disk('public')->url($badge->image_path) : null,
            'creator' => $badge->creator?->only(['id', 'name', 'email']),
        ];
    }

    private function deleteBadgeImage(Badge $badge): void
    {
        if ($badge->image_path) {
            Storage::disk('public')->delete($badge->image_path);
        }
    }
}
