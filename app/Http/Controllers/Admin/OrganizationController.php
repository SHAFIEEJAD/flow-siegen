<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Organizations/Index', [
            'organizations' => Organization::query()
                ->with('creator:id,name,email')
                ->withCount('workshops')
                ->orderBy('name')
                ->get(),
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Organizations/Create', [
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Organization::create([
            ...$this->validatedOrganization($request),
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.organizations.index');
    }

    public function edit(Organization $organization): Response
    {
        return Inertia::render('Admin/Organizations/Edit', [
            'organization' => $organization->only([
                'id',
                'name',
                'type',
                'address',
                'location',
                'contact_person_name',
                'contact_person_email',
                'contact_person_phone',
                'phone',
                'email',
            ]),
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $organization->update($this->validatedOrganization($request));

        return redirect()->route('admin.organizations.index');
    }

    public function destroy(Organization $organization): RedirectResponse
    {
        $organization->delete();

        return redirect()->route('admin.organizations.index');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function typeOptions(): array
    {
        return [
            ['value' => 'school', 'label' => 'School'],
            ['value' => 'university', 'label' => 'University'],
            ['value' => 'company', 'label' => 'Company'],
            ['value' => 'nonprofit', 'label' => 'Nonprofit'],
            ['value' => 'community', 'label' => 'Community partner'],
            ['value' => 'public_institution', 'label' => 'Public institution'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedOrganization(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'contact_person_name' => ['nullable', 'string', 'max:255'],
            'contact_person_email' => ['nullable', 'email', 'max:255'],
            'contact_person_phone' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
    }
}
