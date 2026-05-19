<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SystemLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'source_type' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $logs = SystemLog::query()
            ->with('user:id,name,email')
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['source_type'] ?? null, fn ($query, string $sourceType) => $query->where('source_type', $sourceType))
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('action', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhere('source_type', 'like', "%{$search}%")
                        ->orWhere('error_message', 'like', "%{$search}%");

                    if (is_numeric($search)) {
                        $query->orWhere('source_id', (int) $search);
                    }
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (SystemLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'status' => $log->status,
                'source_type' => $log->source_type,
                'source_id' => $log->source_id,
                'request_json' => $log->request_json,
                'response_json' => $log->response_json,
                'error_message' => $log->error_message,
                'error_json' => $log->error_json,
                'metadata_json' => $log->metadata_json,
                'duration_ms' => $log->duration_ms,
                'created_at' => $log->created_at?->toIso8601String(),
                'created_at_display' => $log->created_at?->format('Y-m-d H:i:s'),
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
            ]);

        return Inertia::render('Admin/SystemLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'action' => $filters['action'] ?? '',
                'status' => $filters['status'] ?? '',
                'source_type' => $filters['source_type'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'options' => [
                'actions' => SystemLog::query()
                    ->select('action')
                    ->distinct()
                    ->orderBy('action')
                    ->pluck('action')
                    ->values(),
                'statuses' => SystemLog::query()
                    ->select('status')
                    ->distinct()
                    ->orderBy('status')
                    ->pluck('status')
                    ->values(),
                'source_types' => SystemLog::query()
                    ->whereNotNull('source_type')
                    ->select('source_type')
                    ->distinct()
                    ->orderBy('source_type')
                    ->pluck('source_type')
                    ->values(),
            ],
        ]);
    }
}
