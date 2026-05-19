<?php

namespace App\Services;

use App\Models\LlmAnalysis;
use App\Models\ParticipantFeedback;
use App\Models\Curriculum;
use App\Models\Topic;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class WorkshopSummaryNlpService
{
    private const MAX_ITEMS_PER_REQUEST = 5;
    private const MAX_TEXT_LENGTH = 500;
    private const MAX_COMPRESSED_TEXT_LENGTH = 250;

    /**
     * @return array<string, mixed>
     */
    public function analyze(Workshop $workshop): array
    {
        if ($analysis = $this->existingAnalysis('workshop', $workshop->id)) {
            $response = $this->analysisResponse($analysis, cached: true);
            $this->logCachedAnalysis('workshop', $workshop->id, $response);

            return $response;
        }

        $baseUrl = rtrim((string) config('services.feedback_nlp.base_url'), '/');
        $apiKey = config('services.feedback_nlp.api_key');

        if (! $apiKey) {
            throw new RuntimeException('Feedback NLP API key is not configured.');
        }

        $workshop->load([
            'organization:id,name,type',
            'participantFeedback.dynamicAnswers.feedbackQuestion',
            'workshopFacilitators.facilitator:id,name,email',
        ])->loadCount(['participants', 'participantFeedback']);

        $feedbackTexts = $this->feedbackTexts($workshop);
        $context = [
            'source_type' => 'workshop',
            'workshop' => $workshop->title,
            'organization' => $workshop->organization?->name,
            'date' => $workshop->workshop_date?->toDateString(),
            'location' => $workshop->workshop_location,
            'expected_participants_count' => $workshop->expected_participants_count,
            'actual_participants_count' => $workshop->actual_participants_count,
            'registered_participants_count' => $workshop->participants_count,
            'received_feedback_count' => $workshop->participant_feedback_count,
        ];

        if ($feedbackTexts === []) {
            throw new RuntimeException('No participant feedback or facilitator reflections are available for this workshop.');
        }

        $feedbackPayload = count($feedbackTexts) > self::MAX_ITEMS_PER_REQUEST
            ? $this->compressedFeedbackTexts($feedbackTexts)
            : $feedbackTexts;

        $result = $this->requestNlpAnalysis('workshop', $workshop->id, $baseUrl, $apiKey, 'api/v1/workshops/analyze', $feedbackPayload, [
            ...$context,
            'source_items_count' => count($feedbackTexts),
            'grouped_items_count' => count($feedbackPayload),
            'compressed' => count($feedbackTexts) > self::MAX_ITEMS_PER_REQUEST,
        ]);
        $analysis = $this->storeAnalysis('workshop', $workshop->id, $result);
        $workshop->clearRelatedReportSummaries();

        return [
            'payload' => [
                'sent_items_count' => count($feedbackTexts),
                'batch_count' => count($feedbackPayload),
                'compressed' => count($feedbackTexts) > self::MAX_ITEMS_PER_REQUEST,
                'context' => $context,
            ],
            'result' => $result,
            'analysis_id' => $analysis->id,
            'cached' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeTopic(Topic $topic): array
    {
        if ($analysis = $this->existingAnalysis('topic', $topic->id)) {
            $response = $this->analysisResponse($analysis, cached: true);
            $this->logCachedAnalysis('topic', $topic->id, $response);

            return $response;
        }

        $topic->load([
            'workshops' => fn ($query) => $query
                ->withCount(['participants', 'participantFeedback'])
                ->with('llmAnalyses')
                ->orderByDesc('workshop_date')
                ->orderByDesc('id'),
        ]);

        return $this->analyzeSavedWorkshopSummaries(
            sourceType: 'topic',
            sourceId: $topic->id,
            label: $topic->title,
            workshops: $topic->workshops,
            context: [
                'source_type' => 'topic',
                'topic' => $topic->title,
                'workshops_count' => $topic->workshops->count(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeCurriculum(Curriculum $curriculum): array
    {
        if ($analysis = $this->existingAnalysis('curriculum', $curriculum->id)) {
            $response = $this->analysisResponse($analysis, cached: true);
            $this->logCachedAnalysis('curriculum', $curriculum->id, $response);

            return $response;
        }

        $curriculum->load([
            'topics:id,title',
            'workshops' => fn ($query) => $query
                ->withCount(['participants', 'participantFeedback'])
                ->with('llmAnalyses')
                ->orderByDesc('workshop_date')
                ->orderByDesc('id'),
        ]);

        return $this->analyzeSavedWorkshopSummaries(
            sourceType: 'curriculum',
            sourceId: $curriculum->id,
            label: "{$curriculum->title} v{$curriculum->version}",
            workshops: $curriculum->workshops,
            context: [
                'source_type' => 'curriculum',
                'curriculum' => $curriculum->title,
                'version' => $curriculum->version,
                'topics' => $curriculum->topics->pluck('title')->values(),
                'workshops_count' => $curriculum->workshops->count(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeFacilitator(User $facilitator): array
    {
        if ($analysis = $this->existingAnalysis('facilitator', $facilitator->id)) {
            $response = $this->analysisResponse($analysis, cached: true);
            $this->logCachedAnalysis('facilitator', $facilitator->id, $response);

            return $response;
        }

        $baseUrl = rtrim((string) config('services.feedback_nlp.base_url'), '/');
        $apiKey = config('services.feedback_nlp.api_key');

        if (! $apiKey) {
            throw new RuntimeException('Feedback NLP API key is not configured.');
        }

        $facilitator->load([
            'facilitatedWorkshops' => fn ($query) => $query
                ->withCount(['participants', 'participantFeedback'])
                ->with('llmAnalyses')
                ->orderByDesc('workshop_date')
                ->orderByDesc('id'),
        ]);

        $workshops = $facilitator->facilitatedWorkshops;

        if ($workshops->isEmpty()) {
            throw new RuntimeException('This facilitator has no workshops to summarize.');
        }

        $missingSummaries = $workshops->filter(fn (Workshop $workshop) => $workshop->llmAnalyses->isEmpty());

        if ($missingSummaries->isNotEmpty()) {
            throw new RuntimeException('Generate or save all workshop summaries before creating the facilitator summary.');
        }

        $summaryTexts = $workshops
            ->map(fn (Workshop $workshop) => $this->workshopSummaryText($workshop))
            ->filter()
            ->values()
            ->all();

        $summaryPayload = count($summaryTexts) > self::MAX_ITEMS_PER_REQUEST
            ? $this->compressedFeedbackTexts($summaryTexts)
            : $summaryTexts;

        $context = [
            'source_type' => 'facilitator',
            'facilitator' => $facilitator->name,
            'facilitator_email' => $facilitator->email,
            'workshops_count' => $workshops->count(),
            'source_items_count' => count($summaryTexts),
            'grouped_items_count' => count($summaryPayload),
            'response_hint' => 'Return compact complete JSON with short arrays.',
        ];

        try {
            $result = $this->requestNlpAnalysis('facilitator', $facilitator->id, $baseUrl, $apiKey, 'api/v1/facilitators/analyze', $summaryPayload, $context);
        } catch (RuntimeException $exception) {
            if (! $this->isInvalidJsonModelResponse($exception)) {
                throw $exception;
            }

            $result = $this->fallbackFacilitatorAnalysis($facilitator, $workshops);
            $this->logFallbackAnalysis('facilitator', $facilitator->id, $result, $exception);
        }

        $analysis = $this->storeAnalysis('facilitator', $facilitator->id, $result);

        return [
            'payload' => [
                'sent_items_count' => count($summaryTexts),
                'batch_count' => count($summaryPayload),
                'compressed' => count($summaryTexts) > self::MAX_ITEMS_PER_REQUEST,
                'context' => $context,
            ],
            'result' => $result,
            'analysis_id' => $analysis->id,
            'cached' => false,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Workshop>  $workshops
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function analyzeSavedWorkshopSummaries(string $sourceType, int $sourceId, string $label, $workshops, array $context): array
    {
        if ($workshops->isEmpty()) {
            throw new RuntimeException("This {$sourceType} has no workshops to summarize.");
        }

        $missingSummaries = $workshops->filter(fn (Workshop $workshop) => $workshop->llmAnalyses->isEmpty());

        if ($missingSummaries->isNotEmpty()) {
            throw new RuntimeException("Generate or save all workshop summaries before creating the {$sourceType} summary.");
        }

        $baseUrl = rtrim((string) config('services.feedback_nlp.base_url'), '/');
        $apiKey = config('services.feedback_nlp.api_key');

        if (! $apiKey) {
            throw new RuntimeException('Feedback NLP API key is not configured.');
        }

        $summaryTexts = $workshops
            ->map(fn (Workshop $workshop) => $this->workshopSummaryText($workshop))
            ->filter()
            ->values()
            ->all();

        $summaryPayload = count($summaryTexts) > self::MAX_ITEMS_PER_REQUEST
            ? $this->compressedFeedbackTexts($summaryTexts)
            : $summaryTexts;

        $requestContext = [
            ...$context,
            'source_items_count' => count($summaryTexts),
            'grouped_items_count' => count($summaryPayload),
            'response_hint' => 'Return compact complete JSON with short arrays.',
        ];

        try {
            $result = $this->requestNlpAnalysis($sourceType, $sourceId, $baseUrl, $apiKey, 'api/v1/aggregate/analyze', $summaryPayload, $requestContext);
        } catch (RuntimeException $exception) {
            if (! $this->isInvalidJsonModelResponse($exception)) {
                throw $exception;
            }

            $result = $this->fallbackAggregateAnalysis($sourceType, $label, $workshops);
            $this->logFallbackAnalysis($sourceType, $sourceId, $result, $exception);
        }

        $analysis = $this->storeAnalysis($sourceType, $sourceId, $result);

        return [
            'payload' => [
                'sent_items_count' => count($summaryTexts),
                'batch_count' => count($summaryPayload),
                'compressed' => count($summaryTexts) > self::MAX_ITEMS_PER_REQUEST,
                'context' => $requestContext,
            ],
            'result' => $result,
            'analysis_id' => $analysis->id,
            'cached' => false,
        ];
    }

    private function existingAnalysis(string $sourceType, int $sourceId): ?LlmAnalysis
    {
        return LlmAnalysis::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->latest('processed_at')
            ->latest()
            ->first();
    }

    private function workshopSummaryText(Workshop $workshop): string
    {
        $analysis = $workshop->llmAnalyses
            ->sortByDesc('processed_at')
            ->sortByDesc('id')
            ->first();
        $result = $analysis?->result_json ?: [];

        return collect([
            "Workshop: {$workshop->title}",
            $workshop->workshop_date ? "Date: {$workshop->workshop_date->toDateString()}" : null,
            "Status: {$workshop->status}",
            "Participants: ".(int) ($workshop->actual_participants_count ?: $workshop->participants_count ?: 0),
            "Feedback count: ".(int) ($workshop->participant_feedback_count ?? 0),
            'Saved summary: '.($result['summary'] ?? $analysis?->summary ?? 'No summary text'),
            filled($result['sentiment'] ?? null) ? 'Sentiment: '.$result['sentiment'] : null,
            filled($result['themes'] ?? null) ? 'Themes: '.$this->compactResultValue($result['themes']) : null,
            filled($result['problems'] ?? null) ? 'Problems: '.$this->compactResultValue($result['problems']) : null,
            filled($result['recommendations'] ?? null) ? 'Recommendations: '.$this->compactResultValue($result['recommendations']) : null,
        ])
            ->filter()
            ->implode("\n");
    }

    private function compactResultValue(mixed $value): string
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item))
                ->filter()
                ->implode(', ');
        }

        return (string) $value;
    }

    private function isInvalidJsonModelResponse(RuntimeException $exception): bool
    {
        return str_contains($exception->getMessage(), 'Model did not return valid JSON');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Workshop>  $workshops
     * @return array<string, mixed>
     */
    private function fallbackFacilitatorAnalysis(User $facilitator, $workshops): array
    {
        $results = $workshops
            ->map(fn (Workshop $workshop) => $workshop->llmAnalyses
                ->sortByDesc('processed_at')
                ->sortByDesc('id')
                ->first()?->result_json ?: [])
            ->filter()
            ->values();

        $themes = $this->frequentResultItems($results->pluck('themes')->all(), limit: 5);
        $problems = $this->frequentResultItems($results->pluck('problems')->all(), limit: 5)
            ->reject(fn (string $item) => in_array(strtolower($item), ['none', 'no problems', 'n/a'], true))
            ->reject(fn (string $item) => str_contains(mb_strtolower($item), 'support')
                || str_contains(mb_strtolower($item), 'encouragement')
                || str_contains(mb_strtolower($item), 'positive'))
            ->values();
        $recommendations = $this->frequentResultItems($results->pluck('recommendations')->all(), limit: 6);
        $strengths = $this->facilitatorStrengths($themes, $results->pluck('summary')->filter()->all());
        $sentimentScores = $results
            ->pluck('sentiment_score')
            ->filter(fn ($score) => is_numeric($score))
            ->values();
        $confidenceScores = $results
            ->pluck('confidence')
            ->filter(fn ($score) => is_numeric($score))
            ->values();
        $averageSentimentScore = $sentimentScores->isEmpty()
            ? null
            : round((float) $sentimentScores->avg(), 2);

        return [
            'sentiment' => $dominantSentiment = $this->dominantSentiment($results->pluck('sentiment')->filter()->all()),
            'sentiment_score' => $averageSentimentScore,
            'summary' => $this->fallbackFacilitatorSummary($facilitator, $workshops->count(), $dominantSentiment, $averageSentimentScore),
            'themes' => $themes->all(),
            'problems' => $problems->all(),
            'recommendations' => $recommendations->all(),
            'strengths' => $strengths->all(),
            'confidence' => $confidenceScores->isEmpty()
                ? null
                : round((float) $confidenceScores->avg(), 2),
            'next_steps' => $recommendations->take(3)->values()->all(),
            'facilitator_recommendations' => $recommendations->take(3)->values()->all(),
            'workshop_recommendations' => $recommendations->slice(3)->take(3)->values()->all(),
        ];
    }

    /**
     * @param  list<mixed>  $values
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function frequentResultItems(array $values, int $limit)
    {
        return collect($values)
            ->flatMap(fn ($value) => is_array($value) ? $value : [$value])
            ->filter(fn ($value) => filled($value) && is_scalar($value))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->countBy(fn (string $value) => mb_strtolower($value))
            ->sortDesc()
            ->keys()
            ->map(fn (string $value) => str($value)->title()->toString())
            ->take($limit)
            ->values();
    }

    /**
     * @param  iterable<string>  $themes
     * @param  list<string>  $summaries
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function facilitatorStrengths(iterable $themes, array $summaries)
    {
        $strengths = collect($themes)
            ->filter(fn (string $theme) => str_contains(mb_strtolower($theme), 'facilitator')
                || str_contains(mb_strtolower($theme), 'support')
                || str_contains(mb_strtolower($theme), 'encouragement')
                || str_contains(mb_strtolower($theme), 'motivation'))
            ->values();

        if ($strengths->isNotEmpty()) {
            return $strengths->take(5)->values();
        }

        return collect($summaries)
            ->flatMap(fn (string $summary) => preg_split('/(?<=[.!?])\s+/', $summary) ?: [])
            ->filter(fn (string $sentence) => str_contains(mb_strtolower($sentence), 'facilitator'))
            ->map(fn (string $sentence) => trim($sentence))
            ->take(5)
            ->values();
    }

    /**
     * @param  list<string>  $sentiments
     */
    private function dominantSentiment(array $sentiments): ?string
    {
        if ($sentiments === []) {
            return null;
        }

        return collect($sentiments)
            ->map(fn (string $sentiment) => mb_strtolower($sentiment))
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();
    }

    private function fallbackFacilitatorSummary(User $facilitator, int $workshopCount, ?string $sentiment, ?float $sentimentScore): string
    {
        $tone = $sentiment ?: ($sentimentScore === null
            ? 'mixed'
            : ($sentimentScore >= 0.6 ? 'positive' : ($sentimentScore >= 0.35 ? 'mixed' : 'challenging')));

        return "{$facilitator->name}'s saved workshop summaries indicate {$tone} facilitator performance across {$workshopCount} workshops, with recurring attention to participant support, practical learning, and workshop improvements.";
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Workshop>  $workshops
     * @return array<string, mixed>
     */
    private function fallbackAggregateAnalysis(string $sourceType, string $label, $workshops): array
    {
        $results = $workshops
            ->map(fn (Workshop $workshop) => $workshop->llmAnalyses
                ->sortByDesc('processed_at')
                ->sortByDesc('id')
                ->first()?->result_json ?: [])
            ->filter()
            ->values();

        $themes = $this->frequentResultItems($results->pluck('themes')->all(), limit: 5);
        $problems = $this->frequentResultItems($results->pluck('problems')->all(), limit: 5);
        $recommendations = $this->frequentResultItems($results->pluck('recommendations')->all(), limit: 6);
        $sentimentScores = $results
            ->pluck('sentiment_score')
            ->filter(fn ($score) => is_numeric($score))
            ->values();
        $confidenceScores = $results
            ->pluck('confidence')
            ->filter(fn ($score) => is_numeric($score))
            ->values();
        $averageSentimentScore = $sentimentScores->isEmpty()
            ? null
            : round((float) $sentimentScores->avg(), 2);

        return [
            'sentiment' => $this->dominantSentiment($results->pluck('sentiment')->filter()->all()),
            'sentiment_score' => $averageSentimentScore,
            'summary' => "Saved workshop summaries for {$sourceType} {$label} indicate recurring themes across {$workshops->count()} workshops.",
            'themes' => $themes->all(),
            'problems' => $problems->all(),
            'recommendations' => $recommendations->all(),
            'strengths' => $themes->take(3)->values()->all(),
            'confidence' => $confidenceScores->isEmpty()
                ? null
                : round((float) $confidenceScores->avg(), 2),
            'next_steps' => $recommendations->take(3)->values()->all(),
            'workshop_recommendations' => $recommendations->take(3)->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function analysisResponse(LlmAnalysis $analysis, bool $cached): array
    {
        return [
            'payload' => [
                'cached' => $cached,
                'processed_at' => $analysis->processed_at?->toIso8601String(),
            ],
            'result' => $analysis->result_json ?: [
                'sentiment' => $analysis->sentiment,
                'summary' => $analysis->summary,
                'themes' => $analysis->themes_json,
                'problems' => $analysis->problems_json,
                'positive_points' => $analysis->positive_points_json,
                'recommendations' => $analysis->recommended_action
                    ? preg_split('/\R/', $analysis->recommended_action)
                    : null,
            ],
            'analysis_id' => $analysis->id,
            'cached' => $cached,
        ];
    }

    /**
     * @param  list<string>  $feedback
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function requestNlpAnalysis(string $sourceType, int $sourceId, string $baseUrl, string $apiKey, string $endpoint, array $feedback, array $context): array
    {
        $endpoint = ltrim($endpoint, '/');
        $payload = [
            'language' => 'en',
            'feedback' => $feedback,
            'context' => $context,
        ];
        $log = app(SystemLogService::class)->start(
            action: $this->logActionFor($sourceType),
            sourceType: $sourceType,
            sourceId: $sourceId,
            request: [
                'endpoint' => $endpoint,
                'payload' => $payload,
            ],
            metadata: [
                'endpoint' => $endpoint,
                'feedback_items_count' => count($feedback),
                'context_source_type' => $context['source_type'] ?? $sourceType,
            ],
        );
        $failureLogged = false;

        try {
            /** @var Response $response */
            $response = Http::acceptJson()
                ->timeout((int) config('services.feedback_nlp.timeout', 20))
                ->withHeaders(['X-API-Key' => $apiKey])
                ->post("{$baseUrl}/{$endpoint}", $payload);

            $responseJson = $response->json();

            if ($response->failed()) {
                $exception = new RuntimeException("Feedback NLP service returned {$response->status()}: ".substr($response->body(), 0, 500));
                app(SystemLogService::class)->failed($log, $exception, [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 5000),
                    'json' => $responseJson,
                ], [
                    'endpoint' => $endpoint,
                    'feedback_items_count' => count($feedback),
                ]);
                $failureLogged = true;

                throw $exception;
            }

            app(SystemLogService::class)->success($log, [
                'status' => $response->status(),
                'json' => $responseJson,
            ], [
                'endpoint' => $endpoint,
                'feedback_items_count' => count($feedback),
            ]);

            return $responseJson;
        } catch (Throwable $exception) {
            if (! $failureLogged) {
                app(SystemLogService::class)->failed($log, $exception, null, [
                    'endpoint' => $endpoint,
                    'feedback_items_count' => count($feedback),
                ]);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function logCachedAnalysis(string $sourceType, int $sourceId, array $response): void
    {
        app(SystemLogService::class)->cached(
            action: $this->logActionFor($sourceType),
            sourceType: $sourceType,
            sourceId: $sourceId,
            response: [
                'analysis_id' => $response['analysis_id'] ?? null,
                'cached' => true,
                'processed_at' => $response['payload']['processed_at'] ?? null,
            ],
            metadata: [
                'analysis_id' => $response['analysis_id'] ?? null,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function logFallbackAnalysis(string $sourceType, int $sourceId, array $result, RuntimeException $exception): void
    {
        $log = app(SystemLogService::class)->start(
            action: $this->logActionFor($sourceType),
            sourceType: $sourceType,
            sourceId: $sourceId,
            request: null,
            metadata: [
                'fallback' => true,
                'reason' => $exception->getMessage(),
            ],
        );

        app(SystemLogService::class)->success($log, $result, [
            'fallback' => true,
        ]);
    }

    private function logActionFor(string $sourceType): string
    {
        return match ($sourceType) {
            'workshop' => 'nlp.workshop.summary',
            'facilitator' => 'nlp.facilitator.summary',
            'topic' => 'nlp.topic.summary',
            'curriculum' => 'nlp.curriculum.summary',
            default => "nlp.{$sourceType}.summary",
        };
    }

    /**
     * @param  list<string>  $feedbackTexts
     * @return list<string>
     */
    private function compressedFeedbackTexts(array $feedbackTexts): array
    {
        return collect(array_chunk($feedbackTexts, self::MAX_ITEMS_PER_REQUEST))
            ->map(fn (array $chunk, int $index) => 'Feedback group '.($index + 1).":\n".collect($chunk)
                ->map(fn (string $text) => '- '.mb_substr($text, 0, self::MAX_COMPRESSED_TEXT_LENGTH))
                ->implode("\n"))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function feedbackTexts(Workshop $workshop): array
    {
        $participantFeedback = $workshop->participantFeedback
            ->map(fn (ParticipantFeedback $feedback) => $this->participantFeedbackText($feedback))
            ->filter()
            ->values();

        $facilitatorReflections = $workshop->workshopFacilitators
            ->filter(fn ($assignment) => filled($assignment->facilitator_reflection))
            ->map(fn ($assignment) => sprintf(
                'Facilitator reflection%s: %s',
                $assignment->facilitator?->name ? " by {$assignment->facilitator->name}" : '',
                $assignment->facilitator_reflection
            ))
            ->values();

        return $participantFeedback
            ->merge($facilitatorReflections)
            ->map(fn (string $text) => mb_strlen($text) > self::MAX_TEXT_LENGTH
                ? mb_substr($text, 0, self::MAX_TEXT_LENGTH).'...'
                : $text)
            ->values()
            ->all();
    }

    private function participantFeedbackText(ParticipantFeedback $feedback): string
    {
        $parts = [];

        if (filled($feedback->written_feedback)) {
            $parts[] = "Participant written feedback: {$feedback->written_feedback}";
        }

        $ratings = collect([
            'overall' => $feedback->rating_overall,
            'clarity' => $feedback->rating_clarity,
            'fun' => $feedback->rating_fun,
            'pacing' => $feedback->rating_pacing,
            'difficulty' => $feedback->rating_difficulty,
            'facilitator' => $feedback->rating_facilitator,
        ])->filter(fn ($value) => filled($value));

        if ($ratings->isNotEmpty()) {
            $parts[] = 'Ratings: '.$ratings
                ->map(fn ($value, $key) => "{$key} {$value}/5")
                ->implode(', ');
        }

        $dynamicAnswers = $feedback->dynamicAnswers
            ->map(function ($answer) {
                $value = $answer->answer_text;

                if ($answer->is_boolean) {
                    $value = $answer->answer_boolean === null ? null : ($answer->answer_boolean ? 'yes' : 'no');
                } elseif ($answer->is_range) {
                    $value = $answer->answer_numeric;
                }

                return filled($value)
                    ? "{$answer->feedbackQuestion?->title}: {$value}"
                    : null;
            })
            ->filter()
            ->implode('; ');

        if ($dynamicAnswers !== '') {
            $parts[] = "Dynamic answers: {$dynamicAnswers}";
        }

        return implode("\n", $parts);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function storeAnalysis(string $sourceType, int $sourceId, array $result): LlmAnalysis
    {
        return LlmAnalysis::create([
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'model_name' => (string) config('services.feedback_nlp.model_name', 'feedback-nlp-service'),
            'sentiment' => $result['sentiment'] ?? null,
            'summary' => $result['summary'] ?? null,
            'themes_json' => $result['themes'] ?? null,
            'problems_json' => $result['problems'] ?? null,
            'positive_points_json' => $result['positive_points']
                ?? $result['positives']
                ?? $result['helpful_points']
                ?? $result['strengths']
                ?? null,
            'recommended_action' => $this->recommendedActionText($result['recommendations'] ?? null),
            'result_json' => $result,
            'processed_at' => now(),
        ]);
    }

    private function recommendedActionText(mixed $recommendations): ?string
    {
        if (is_array($recommendations)) {
            return collect($recommendations)
                ->filter()
                ->implode("\n");
        }

        return filled($recommendations) ? (string) $recommendations : null;
    }
}
