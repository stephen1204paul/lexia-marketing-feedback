<?php

namespace App\Services;

use App\Models\Analysis;
use App\Models\Asset;
use App\Notifications\AnalysisCompleted;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AiAnalysisService
{
    public function analyze(Asset $asset, ?string $modelKey = null): Analysis
    {
        $resolvedModel = $modelKey ?? $asset->team->aiModel();
        [$provider, $modelId] = $this->parseModelKey($resolvedModel);

        $analysis = Analysis::create([
            'asset_id' => $asset->id,
            'type' => 'ai_prediction',
            'model' => $resolvedModel,
            'status' => 'processing',
        ]);

        $startTime = microtime(true);

        try {
            $image = $this->resolveImage($asset);
            $response = $this->callProvider($provider, $modelId, $asset, $image);

            $parsed = $this->parseResponse($response);

            $goalScore = isset($parsed['goal_effectiveness']['score'])
                ? (int) $parsed['goal_effectiveness']['score']
                : null;

            $analysis->update([
                'status' => 'complete',
                'results' => $parsed,
                'overall_score' => $parsed['overall_score'] ?? null,
                'goal_score' => $goalScore,
                'processing_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
            ]);

            $this->createFeedbackItems($analysis, $parsed['items'] ?? []);

            $asset->update(['status' => 'analyzed']);

            // Notify asset owner
            $asset->loadMissing('user');
            if ($asset->user) {
                $asset->user->notify(new AnalysisCompleted($asset, $analysis));
            }
        } catch (\Throwable $e) {
            Log::error('AI analysis failed', [
                'asset_id' => $asset->id,
                'analysis_id' => $analysis->id,
                'model' => $resolvedModel,
                'error' => $e->getMessage(),
            ]);

            $analysis->update([
                'status' => 'failed',
                'results' => ['error' => $e->getMessage()],
                'processing_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
            ]);

            throw $e;
        }

        return $analysis;
    }

    /**
     * @return array{data: string, media_type: string}
     */
    public function resolveImage(Asset $asset): array
    {
        $path = $asset->file_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            throw new \RuntimeException("Asset file not found: {$path}");
        }

        $contents = Storage::disk('local')->get($path);
        $mimeType = Storage::disk('local')->mimeType($path);

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (! in_array($mimeType, $allowedTypes)) {
            throw new \RuntimeException("Unsupported image type: {$mimeType}");
        }

        return [
            'data' => base64_encode($contents),
            'media_type' => $mimeType,
        ];
    }

    /**
     * @param  array{data: string, media_type: string}  $image
     * @return array<string, mixed>
     */
    protected function callProvider(string $provider, string $modelId, Asset $asset, array $image): array
    {
        return match ($provider) {
            'anthropic' => $this->callAnthropic($modelId, $asset, $image),
            'openrouter' => $this->callOpenRouter($modelId, $asset, $image),
            default => throw new \RuntimeException("Unknown provider: {$provider}"),
        };
    }

    /**
     * @param  array{data: string, media_type: string}  $image
     * @return array<string, mixed>
     */
    protected function callAnthropic(string $modelId, Asset $asset, array $image): array
    {
        $apiKey = config('ai-models.providers.anthropic.api_key');

        if (! $apiKey) {
            throw new \RuntimeException('Anthropic API key not configured');
        }

        $maxTokens = config("ai-models.providers.anthropic.models.{$modelId}.max_tokens", 4096);

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->timeout(90)->post(config('ai-models.providers.anthropic.base_url').'/messages', [
            'model' => $modelId,
            'max_tokens' => $maxTokens,
            'system' => $this->buildSystemPrompt(),
            'messages' => [[
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'image',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $image['media_type'],
                            'data' => $image['data'],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => $this->buildUserPrompt($asset),
                    ],
                ],
            ]],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'Anthropic API error: '.$response->status().' - '.$response->body()
            );
        }

        $json = $response->json();

        return ['text' => $json['content'][0]['text'] ?? ''];
    }

    /**
     * @param  array{data: string, media_type: string}  $image
     * @return array<string, mixed>
     */
    protected function callOpenRouter(string $modelId, Asset $asset, array $image): array
    {
        $apiKey = config('ai-models.providers.openrouter.api_key');

        if (! $apiKey) {
            throw new \RuntimeException('OpenRouter API key not configured');
        }

        $maxTokens = config("ai-models.providers.openrouter.models.{$modelId}.max_tokens", 4096);
        $dataUrl = "data:{$image['media_type']};base64,{$image['data']}";

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'HTTP-Referer' => config('app.url'),
            'X-Title' => config('app.name'),
        ])->timeout(90)->post(config('ai-models.providers.openrouter.base_url').'/chat/completions', [
            'model' => $modelId,
            'max_tokens' => $maxTokens,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $this->buildSystemPrompt(),
                ],
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'image_url',
                            'image_url' => ['url' => $dataUrl],
                        ],
                        [
                            'type' => 'text',
                            'text' => $this->buildUserPrompt($asset),
                        ],
                    ],
                ],
            ],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'OpenRouter API error: '.$response->status().' - '.$response->body()
            );
        }

        $json = $response->json();

        return ['text' => $json['choices'][0]['message']['content'] ?? ''];
    }

    /**
     * @param  array<string, mixed>  $items
     */
    public function createFeedbackItems(Analysis $analysis, array $items): void
    {
        foreach ($items as $index => $item) {
            $analysis->feedbackItems()->create([
                'category' => $item['category'] ?? 'technical',
                'severity' => $item['severity'] ?? 'suggestion',
                'title' => $item['title'] ?? 'Untitled',
                'description' => $item['description'] ?? '',
                'recommendation' => $item['recommendation'] ?? '',
                'score_impact' => $item['score_impact'] ?? 0,
                'source' => 'ai',
                'order' => $index,
            ]);
        }
    }

    /**
     * @param  array{text: string}  $apiResponse
     * @return array<string, mixed>
     */
    protected function parseResponse(array $apiResponse): array
    {
        $text = $apiResponse['text'] ?? '';

        // Extract JSON from possible markdown code blocks
        if (preg_match('/```(?:json)?\s*([\s\S]*?)```/', $text, $matches)) {
            $text = trim($matches[1]);
        }

        $parsed = json_decode(trim($text), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Failed to parse AI response as JSON: '.json_last_error_msg());
        }

        if (! isset($parsed['overall_score']) || ! isset($parsed['items'])) {
            throw new \RuntimeException('AI response missing required fields (overall_score, items)');
        }

        return $parsed;
    }

    /**
     * @return array{string, string}
     */
    protected function parseModelKey(string $modelKey): array
    {
        $slashPos = strpos($modelKey, '/');

        if ($slashPos === false) {
            throw new \RuntimeException("Invalid model key format: {$modelKey}. Expected 'provider/model-id'.");
        }

        $provider = substr($modelKey, 0, $slashPos);
        $modelId = substr($modelKey, $slashPos + 1);

        return [$provider, $modelId];
    }

    protected function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a marketing asset analysis expert specializing in conversion optimization and the Malaysian market. Analyze the provided marketing asset image and return a structured JSON assessment.

You MUST respond with ONLY valid JSON (no markdown, no explanation) in this exact format:
{
  "overall_score": <integer 0-100>,
  "summary": "<brief 1-2 sentence assessment>",
  "items": [
    {
      "category": "<technical|behavioral|psychology|cultural>",
      "severity": "<critical|warning|suggestion>",
      "title": "<short title>",
      "description": "<detailed observation>",
      "recommendation": "<specific actionable advice>",
      "score_impact": <integer 0-25>
    }
  ]
}

Category definitions:
- technical: layout, typography, color contrast, responsive design, accessibility, image quality
- behavioral: CTA effectiveness, user flow, visual hierarchy, attention path, information architecture
- psychology: emotional impact, trust signals, cognitive load, persuasion techniques, social proof
- cultural: Malaysian market fit, WhatsApp/contact visibility, local payment methods (FPX, Touch 'n Go, GrabPay), bilingual considerations (BM/EN), local trust signals

If the asset has a stated goal, also include a "goal_effectiveness" section in your JSON:
"goal_effectiveness": {
  "score": <integer 0-100>,
  "strengths": ["..."],
  "weaknesses": ["..."],
  "recommendations": ["..."]
}
Only include goal_effectiveness if the user prompt specifies a GOAL.

Provide 5-10 feedback items covering all four categories. Be specific and actionable. Score impact should reflect how much fixing this item would improve the overall score.
PROMPT;
    }

    protected function buildUserPrompt(Asset $asset): string
    {
        $name = $asset->name ?? 'Unnamed asset';
        $type = $asset->type;
        $url = $asset->original_url;

        $prompt = "Analyze this marketing asset: \"{$name}\" (type: {$type}).";

        if ($url) {
            $prompt .= " Original URL: {$url}.";
        }

        $prompt .= ' Provide your analysis focusing on conversion optimization for the Malaysian SME market.';

        if ($asset->hasGoal()) {
            $goalLabels = [
                'cta_click' => 'Drive clicks/CTA conversions',
                'whatsapp_lead' => 'Generate WhatsApp leads',
                'form_signup' => 'Drive form signups',
                'awareness' => 'Build brand awareness',
                'engagement' => 'Maximize engagement',
            ];

            $goalLabel = $goalLabels[$asset->goal_type] ?? $asset->goal_type;
            $prompt .= "\n\nGOAL: This asset's primary objective is \"{$goalLabel}\".";

            if (! empty($asset->goal_regions)) {
                $regionDescs = [];
                foreach ($asset->goal_regions as $region) {
                    $x1 = (int) (($region['x'] ?? 0) * 100);
                    $y1 = (int) (($region['y'] ?? 0) * 100);
                    $x2 = (int) ((($region['x'] ?? 0) + ($region['width'] ?? 0)) * 100);
                    $y2 = (int) ((($region['y'] ?? 0) + ($region['height'] ?? 0)) * 100);
                    $label = $region['label'] ?? 'Unnamed region';
                    $regionDescs[] = "\"{$label}\" at {$x1}-{$x2}% width, {$y1}-{$y2}% height";
                }
                $prompt .= "\nGOAL REGIONS: The CTA/goal areas are at: ".implode('; ', $regionDescs).'.';
            }

            $prompt .= "\n\nEvaluate specifically:\n1. Is the goal area visually prominent enough?\n2. Does the visual hierarchy lead toward the goal region?\n3. Are there competing elements that distract from the goal?\n4. For the Malaysian market, is the goal element culturally appropriate?";
        }

        return $prompt;
    }
}
