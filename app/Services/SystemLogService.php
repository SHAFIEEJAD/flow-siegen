<?php

namespace App\Services;

use App\Models\SystemLog;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use JsonSerializable;
use Throwable;

class SystemLogService
{
    private const REDACTED = '[redacted]';

    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'api_key',
        'apikey',
        'authorization',
        'password',
        'secret',
        'token',
        'x-api-key',
    ];

    public function start(string $action, ?string $sourceType = null, int|string|null $sourceId = null, mixed $request = null, array $metadata = []): SystemLog
    {
        $metadata = [
            ...$metadata,
            '_started_at_microtime' => microtime(true),
            'started_at' => now()->toIso8601String(),
        ];

        return $this->persist([
            'action' => $action,
            'status' => SystemLog::STATUS_STARTED,
            'user_id' => auth()->id(),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'request_json' => $this->redact($request),
            'metadata_json' => $this->redact($metadata),
        ]);
    }

    public function success(SystemLog $log, mixed $response = null, array $metadata = []): SystemLog
    {
        return $this->finish($log, SystemLog::STATUS_SUCCESS, [
            'response_json' => $this->redact($response),
            'metadata_json' => $this->mergedMetadata($log, $metadata),
        ]);
    }

    public function failed(SystemLog $log, Throwable|string $error, mixed $response = null, array $metadata = []): SystemLog
    {
        return $this->finish($log, SystemLog::STATUS_FAILED, [
            'response_json' => $this->redact($response),
            'error_message' => $error instanceof Throwable ? $error->getMessage() : $error,
            'error_json' => $this->redact($this->errorPayload($error)),
            'metadata_json' => $this->mergedMetadata($log, $metadata),
        ]);
    }

    public function cached(string $action, ?string $sourceType = null, int|string|null $sourceId = null, mixed $response = null, array $metadata = []): SystemLog
    {
        return $this->persist([
            'action' => $action,
            'status' => SystemLog::STATUS_CACHED,
            'user_id' => auth()->id(),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'response_json' => $this->redact($response),
            'metadata_json' => $this->redact($metadata),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persist(array $attributes): SystemLog
    {
        try {
            return SystemLog::create($attributes);
        } catch (Throwable $exception) {
            report($exception);

            return new SystemLog($attributes);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function finish(SystemLog $log, string $status, array $attributes): SystemLog
    {
        $attributes = [
            ...$attributes,
            'status' => $status,
            'duration_ms' => $this->durationMs($log),
        ];

        try {
            if ($log->exists) {
                $log->update($attributes);

                return $log->refresh();
            }

            $log->fill($attributes);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $log;
    }

    private function durationMs(SystemLog $log): ?int
    {
        $startedAt = Arr::get($log->metadata_json ?? [], '_started_at_microtime');

        if (is_numeric($startedAt)) {
            return max(0, (int) round((microtime(true) - (float) $startedAt) * 1000));
        }

        if ($log->created_at) {
            return max(0, (int) $log->created_at->diffInMilliseconds(now()));
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function mergedMetadata(SystemLog $log, array $metadata): array
    {
        return $this->redact([
            ...($log->metadata_json ?? []),
            ...$metadata,
        ]);
    }

    private function errorPayload(Throwable|string $error): array|string
    {
        if (! $error instanceof Throwable) {
            return ['message' => $error];
        }

        return [
            'class' => $error::class,
            'message' => $error->getMessage(),
            'code' => $error->getCode(),
        ];
    }

    private function redact(mixed $value): mixed
    {
        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif ($value instanceof JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        if (is_array($value)) {
            return collect($value)
                ->mapWithKeys(fn (mixed $item, string|int $key) => [
                    $key => $this->isSensitiveKey((string) $key)
                        ? self::REDACTED
                        : $this->redact($item),
                ])
                ->all();
        }

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = str($key)->lower()->replace(['_', '-'], '')->toString();

        foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
            $sensitive = str($sensitiveKey)->lower()->replace(['_', '-'], '')->toString();

            if (str_contains($normalized, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
