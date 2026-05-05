<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
            'facilitators' => User::query()
                ->where('type', User::TYPE_FACILITATOR)
                ->orderBy('name')
                ->get(['id', 'name', 'first_name', 'last_name', 'email', 'phone', 'is_active', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Facilitators/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::create($validated + [
            'type' => User::TYPE_FACILITATOR,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.facilitators.index');
    }

    public function edit(User $facilitator): Response
    {
        $this->ensureFacilitator($facilitator);

        return Inertia::render('Admin/Facilitators/Edit', [
            'facilitator' => $facilitator->only(['id', 'name', 'first_name', 'last_name', 'email', 'phone', 'is_active']),
        ]);
    }

    public function update(Request $request, User $facilitator): RedirectResponse
    {
        $this->ensureFacilitator($facilitator);

        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($facilitator)],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $facilitator->update($validated + [
            'type' => User::TYPE_FACILITATOR,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.facilitators.index');
    }

    public function destroy(User $facilitator): RedirectResponse
    {
        $this->ensureFacilitator($facilitator);
        $facilitator->delete();

        return redirect()->route('admin.facilitators.index');
    }

    private function ensureFacilitator(User $user): void
    {
        abort_unless($user->isFacilitator(), 404);
    }
}
