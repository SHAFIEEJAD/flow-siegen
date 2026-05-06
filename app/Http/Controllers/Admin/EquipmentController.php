<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EquipmentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Equipment/Index', [
            'equipment' => Equipment::query()
                ->withCount('workshops')
                ->orderBy('name')
                ->get()
                ->map(fn (Equipment $equipment) => [
                    ...$equipment->toArray(),
                    'last_maintenance_date' => $equipment->last_maintenance_date?->toDateString(),
                ]),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Equipment/Create', [
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Equipment::create($this->validatedEquipment($request));

        return redirect()->route('admin.equipment.index');
    }

    public function edit(Equipment $equipment): Response
    {
        return Inertia::render('Admin/Equipment/Edit', [
            'equipment' => [
                ...$equipment->only([
                    'id',
                    'name',
                    'type',
                    'model',
                    'status',
                    'location',
                    'notes',
                ]),
                'last_maintenance_date' => $equipment->last_maintenance_date?->toDateString(),
            ],
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $equipment->update($this->validatedEquipment($request));

        return redirect()->route('admin.equipment.index');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        $equipment->delete();

        return redirect()->route('admin.equipment.index');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return [
            ['value' => 'available', 'label' => 'Available'],
            ['value' => 'in_use', 'label' => 'In use'],
            ['value' => 'maintenance', 'label' => 'Maintenance'],
            ['value' => 'out_of_service', 'label' => 'Out of service'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedEquipment(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(collect($this->statusOptions())->pluck('value')->all())],
            'location' => ['nullable', 'string', 'max:255'],
            'last_maintenance_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
