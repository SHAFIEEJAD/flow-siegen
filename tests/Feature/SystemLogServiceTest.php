<?php

namespace Tests\Feature;

use App\Models\SystemLog;
use App\Models\User;
use App\Services\SystemLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class SystemLogServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_started_then_success_log_with_redaction(): void
    {
        $user = User::factory()->create();
        $service = app(SystemLogService::class);

        $this->actingAs($user);

        $log = $service->start(
            action: 'nlp.workshop.summary',
            sourceType: 'workshop',
            sourceId: 12,
            request: [
                'feedback' => ['Great session'],
                'api_key' => 'secret-value',
                'nested' => [
                    'Authorization' => 'Bearer token',
                    'safe' => 'visible',
                ],
            ],
            metadata: ['endpoint' => 'api/v1/workshops/analyze'],
        );

        $finished = $service->success($log, [
            'status' => 200,
            'json' => ['summary' => 'Useful workshop'],
        ]);

        $this->assertTrue($finished->exists);
        $this->assertSame(SystemLog::STATUS_SUCCESS, $finished->status);
        $this->assertSame($user->id, $finished->user_id);
        $this->assertSame('workshop', $finished->source_type);
        $this->assertSame(12, $finished->source_id);
        $this->assertSame('[redacted]', $finished->request_json['api_key']);
        $this->assertSame('[redacted]', $finished->request_json['nested']['Authorization']);
        $this->assertSame('visible', $finished->request_json['nested']['safe']);
        $this->assertSame('Useful workshop', $finished->response_json['json']['summary']);
        $this->assertIsInt($finished->duration_ms);
    }

    public function test_it_creates_failed_log_with_error_payload(): void
    {
        $service = app(SystemLogService::class);
        $log = $service->start('nlp.workshop.summary', 'workshop', 44, ['feedback' => ['Bad request']]);

        $finished = $service->failed($log, new RuntimeException('NLP service exploded'), [
            'status' => 500,
            'body' => '{"detail":"failed"}',
        ]);

        $this->assertSame(SystemLog::STATUS_FAILED, $finished->status);
        $this->assertSame('NLP service exploded', $finished->error_message);
        $this->assertSame(RuntimeException::class, $finished->error_json['class']);
        $this->assertSame(500, $finished->response_json['status']);
    }

    public function test_it_creates_cached_log_entry(): void
    {
        $service = app(SystemLogService::class);

        $log = $service->cached(
            action: 'nlp.topic.summary',
            sourceType: 'topic',
            sourceId: 5,
            response: ['analysis_id' => 99, 'cached' => true],
            metadata: ['analysis_id' => 99],
        );

        $this->assertTrue($log->exists);
        $this->assertSame(SystemLog::STATUS_CACHED, $log->status);
        $this->assertSame('nlp.topic.summary', $log->action);
        $this->assertSame(99, $log->response_json['analysis_id']);
    }

    public function test_logging_failure_does_not_throw(): void
    {
        $service = app(SystemLogService::class);

        Schema::drop('system_logs');

        $log = $service->start(
            action: 'nlp.workshop.summary',
            sourceType: 'workshop',
            sourceId: 77,
            request: ['token' => 'secret'],
        );

        $this->assertFalse($log->exists);
        $this->assertSame(SystemLog::STATUS_STARTED, $log->status);
        $this->assertSame('[redacted]', $log->request_json['token']);
    }
}
