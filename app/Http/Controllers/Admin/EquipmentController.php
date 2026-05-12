<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Workshop;
use App\Models\WorkshopEquipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function reportIssue(Request $request, Equipment $equipment): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $workshop = Workshop::query()
            ->whereHas('equipment', fn ($query) => $query->where('equipment.id', $equipment->id))
            ->orderByDesc('workshop_date')
            ->orderByDesc('id')
            ->first()
            ?? Workshop::query()
                ->orderByDesc('workshop_date')
                ->orderByDesc('id')
                ->first();

        if (! $workshop) {
            return back()->withErrors([
                'notes' => 'Create a workshop before reporting equipment issues from the dashboard.',
            ]);
        }

        DB::transaction(function () use ($equipment, $workshop, $validated, $request) {
            $issue = WorkshopEquipment::query()->firstOrNew([
                'workshop_id' => $workshop->id,
                'equipment_id' => $equipment->id,
            ]);

            $note = trim((string) ($validated['notes'] ?? ''));
            $existingNotes = trim((string) $issue->notes);
            $issueNotes = $existingNotes;

            if ($note !== '') {
                $reportedNote = now()->format('Y-m-d H:i').' - '.$note;
                $issueNotes = $existingNotes !== '' ? $existingNotes."\n\n".$reportedNote : $reportedNote;
            }

            $issue->fill([
                'issue_reported' => true,
                'notes' => $issueNotes !== '' ? $issueNotes : 'Reported from dashboard equipment view.',
                'reported_by' => $request->user()?->id,
            ]);
            $issue->save();

            $equipment->update([
                'status' => 'unavailable',
            ]);
        });

        return redirect()->route('admin.dashboard');
    }

    public function resolveIssue(Equipment $equipment): RedirectResponse
    {
        $equipment->update([
            'status' => 'available',
        ]);

        return redirect()->route('admin.dashboard');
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
            ['value' => 'unavailable', 'label' => 'Unavailable'],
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
