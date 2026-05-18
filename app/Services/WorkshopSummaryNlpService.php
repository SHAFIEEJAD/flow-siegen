<?php

namespace App\Services;

use App\Models\LlmAnalysis;
use App\Models\ParticipantFeedback;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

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
            return $this->analysisResponse($analysis, cached: true);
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
            'summary_request' => 'Return compact valid JSON only. Create an overall workshop evaluation including sentiment, positives, negatives, helpful aspects, problems, and recommendations.',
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

        $result = $this->postAnalysis($baseUrl, $apiKey, $feedbackPayload, [
            ...$context,
            'summary_request' => count($feedbackTexts) > self::MAX_ITEMS_PER_REQUEST
                ? 'Return compact valid JSON only. Create an overall workshop evaluation from these grouped excerpts. Keep all fields concise.'
                : $context['summary_request'],
            'source_items_count' => count($feedbackTexts),
            'grouped_items_count' => count($feedbackPayload),
        ]);
        $analysis = $this->storeAnalysis('workshop', $workshop->id, $result);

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
    public function analyzeFacilitator(User $facilitator): array
    {
        if ($analysis = $this->existingAnalysis('facilitator', $facilitator->id)) {
            return $this->analysisResponse($analysis, cached: true);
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
            'summary_request' => 'Return compact valid JSON only. Create an overall facilitator evaluation from saved workshop summaries, including sentiment, strengths, weaknesses, recurring themes, problems, helpful aspects, and recommendations.',
            'source_type' => 'facilitator',
            'facilitator' => $facilitator->name,
            'facilitator_email' => $facilitator->email,
            'workshops_count' => $workshops->count(),
            'source_items_count' => count($summaryTexts),
            'grouped_items_count' => count($summaryPayload),
        ];

        $result = $this->postAnalysis($baseUrl, $apiKey, $summaryPayload, $context);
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
    private function postAnalysis(string $baseUrl, string $apiKey, array $feedback, array $context): array
    {
        /** @var Response $response */
        $response = Http::acceptJson()
            ->timeout((int) config('services.feedback_nlp.timeout', 20))
            ->withHeaders(['X-API-Key' => $apiKey])
            ->post("{$baseUrl}/analyze-feedback", [
                'language' => 'en',
                'feedback' => $feedback,
                'context' => $context,
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Feedback NLP service returned {$response->status()}: ".substr($response->body(), 0, 500));
        }

        return $response->json();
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
