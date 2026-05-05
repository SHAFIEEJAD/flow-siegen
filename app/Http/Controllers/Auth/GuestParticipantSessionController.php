<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GuestParticipantSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Participant/Auth/GuestStart');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'age' => ['nullable', 'integer', 'min:6', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'highest_education' => ['nullable', 'string', 'max:255'],
            'is_student' => ['nullable', 'boolean'],
            'school_type' => ['nullable', 'string', 'max:255'],
        ]);

        $participant = Participant::create([
            'username' => $this->uniqueGuestUsername($validated['username']),
            'age' => $validated['age'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'highest_education' => $validated['highest_education'] ?? null,
            'is_student' => $request->boolean('is_student'),
            'school_type' => $validated['school_type'] ?? null,
        ]);

        Auth::guard('participant')->login($participant);
        $request->session()->regenerate();

        return redirect()->route('participant.dashboard');
    }

    private function uniqueGuestUsername(string $username): string
    {
        $base = Str::of($username)->trim()->lower()->replaceMatches('/[^a-z0-9]+/', '-')->trim('-');
        $base = $base->isNotEmpty() ? $base->toString() : 'guest';
        $candidate = $base;

        while (Participant::where('username', $candidate)->exists()) {
            $candidate = $base.'-'.Str::lower(Str::random(6));
        }

        return $candidate;
    }
}
