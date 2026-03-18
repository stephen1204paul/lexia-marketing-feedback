<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\GeneratedImage;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

class ImageGenerationService
{
    /**
     * Generate an improved image via AI.
     *
     * @return array{file_path: string, thumbnail_path: string, metadata: array<string, mixed>}
     */
    public function generate(GeneratedImage $generatedImage): array
    {
        $generatedImage->update(['status' => 'processing']);

        $startTime = microtime(true);

        try {
            $asset = $generatedImage->asset;
            $analysis = $generatedImage->analysis;

            $suggestions = $analysis?->improvement_suggestions ?? [];

            if ($generatedImage->mode === 'edit_region') {
                $messages = $this->buildEditRegionMessages($asset, $analysis, $suggestions, $generatedImage->prompt);
            } else {
                $messages = $this->buildFullRedesignMessages($asset, $analysis, $suggestions, $generatedImage->prompt);
            }

            $modelConfig = $this->resolveModelConfig($generatedImage->model);
            $result = $this->callOpenRouter($modelConfig['model_id'], $messages, $modelConfig['timeout']);

            $imageData = $this->extractImageFromResponse($result);

            if (! $imageData) {
                throw new \RuntimeException('No image returned in AI response');
            }

            $stored = $this->storeImage($imageData['data'], $imageData['media_type'], $asset);

            $processingTime = (int) ((microtime(true) - $startTime) * 1000);

            $generatedImage->update([
                'status' => 'complete',
                'file_path' => $stored['file_path'],
                'thumbnail_path' => $stored['thumbnail_path'],
                'processing_time_ms' => $processingTime,
                'metadata' => array_merge($generatedImage->metadata ?? [], [
                    'completed_at' => now()->toIso8601String(),
                ]),
            ]);

            return $stored + ['metadata' => $generatedImage->fresh()->metadata];
        } catch (\Throwable $e) {
            $processingTime = (int) ((microtime(true) - $startTime) * 1000);

            Log::error('Image generation failed', [
                'generated_image_id' => $generatedImage->id,
                'asset_id' => $generatedImage->asset_id,
                'error' => $e->getMessage(),
            ]);

            $generatedImage->update([
                'status' => 'failed',
                'processing_time_ms' => $processingTime,
                'metadata' => array_merge($generatedImage->metadata ?? [], [
                    'error' => $e->getMessage(),
                    'failed_at' => now()->toIso8601String(),
                ]),
            ]);

            throw $e;
        }
    }

    /**
     * Build messages for a full redesign (text-only prompt).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildFullRedesignMessages(Asset $asset, ?object $analysis, array $suggestions, string $customPrompt = ''): array
    {
        $prompt = $this->buildFullRedesignPrompt($asset, $analysis, $suggestions, $customPrompt);

        return [
            [
                'role' => 'user',
                'content' => $prompt,
            ],
        ];
    }

    /**
     * Build messages for edit region (includes original image).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildEditRegionMessages(Asset $asset, ?object $analysis, array $suggestions, string $customPrompt = ''): array
    {
        $image = app(AiAnalysisService::class)->resolveImage($asset);
        $dataUrl = "data:{$image['media_type']};base64,{$image['data']}";

        $prompt = $this->buildEditRegionPrompt($asset, $analysis, $suggestions, $customPrompt);

        return [
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'image_url',
                        'image_url' => ['url' => $dataUrl],
                    ],
                    [
                        'type' => 'text',
                        'text' => $prompt,
                    ],
                ],
            ],
        ];
    }

    /**
     * Build a text prompt for full redesign.
     */
    public function buildFullRedesignPrompt(Asset $asset, ?object $analysis, array $suggestions, string $customPrompt = ''): string
    {
        $name = $asset->name ?? 'marketing asset';
        $goalLabel = $this->goalLabel($asset);

        $prompt = "Generate an improved version of a marketing asset called \"{$name}\".";

        if ($goalLabel) {
            $prompt .= "\n\nPrimary goal: {$goalLabel}.";
        }

        if (! empty($suggestions)) {
            $prompt .= "\n\nKey improvements to address:";
            foreach (array_slice($suggestions, 0, 5) as $i => $s) {
                $hint = $s['generation_prompt_hint'] ?? $s['suggestion'] ?? '';
                $prompt .= "\n".($i + 1).'. '.$hint;
            }
        }

        if ($customPrompt) {
            $prompt .= "\n\nAdditional instructions: {$customPrompt}";
        }

        $prompt .= "\n\nCreate a clean, professional marketing image optimized for the Malaysian market. Ensure the CTA/goal element is visually prominent with strong contrast and clear hierarchy.";

        return $prompt;
    }

    /**
     * Build a text prompt for edit region mode.
     */
    public function buildEditRegionPrompt(Asset $asset, ?object $analysis, array $suggestions, string $customPrompt = ''): string
    {
        $goalLabel = $this->goalLabel($asset);
        $regions = $asset->goal_regions ?? [];

        $prompt = 'Modify this marketing image to improve its effectiveness.';

        if ($goalLabel) {
            $prompt .= " The primary goal is: {$goalLabel}.";
        }

        if (! empty($regions)) {
            $region = $regions[0];
            $x = (int) (($region['x'] ?? 0) * 100);
            $y = (int) (($region['y'] ?? 0) * 100);
            $w = (int) (($region['width'] ?? 0) * 100);
            $h = (int) (($region['height'] ?? 0) * 100);
            $label = $region['label'] ?? 'goal element';
            $prompt .= " Focus on improving the \"{$label}\" area (approximately {$x}-".($x + $w)."% horizontal, {$y}-".($y + $h).'% vertical).';
        }

        if (! empty($suggestions)) {
            $prompt .= "\n\nSpecific improvements needed:";
            foreach (array_slice($suggestions, 0, 3) as $i => $s) {
                $hint = $s['generation_prompt_hint'] ?? $s['suggestion'] ?? '';
                $prompt .= "\n".($i + 1).'. '.$hint;
            }
        }

        if ($customPrompt) {
            $prompt .= "\n\nAdditional instructions: {$customPrompt}";
        }

        $prompt .= "\n\nKeep the overall layout and branding consistent. Only modify elements that need improvement.";

        return $prompt;
    }

    /**
     * Call OpenRouter API for image generation.
     *
     * @return array<string, mixed>
     */
    public function callOpenRouter(string $modelId, array $messages, int $timeout = 120): array
    {
        $apiKey = config('ai-models.providers.openrouter.api_key');

        if (! $apiKey) {
            throw new \RuntimeException('OpenRouter API key not configured');
        }

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'HTTP-Referer' => config('app.url'),
            'X-Title' => config('app.name'),
        ])->timeout($timeout)->post(config('ai-models.providers.openrouter.base_url').'/chat/completions', [
            'model' => $modelId,
            'max_tokens' => 8192,
            'messages' => $messages,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'OpenRouter API error: '.$response->status().' - '.$response->body()
            );
        }

        return $response->json();
    }

    /**
     * Extract image data from OpenRouter response.
     *
     * @return array{data: string, media_type: string}|null
     */
    private function extractImageFromResponse(array $response): ?array
    {
        $content = $response['choices'][0]['message']['content'] ?? null;

        if (! $content) {
            return null;
        }

        // Content may be a string with base64, or an array of parts
        if (is_array($content)) {
            foreach ($content as $part) {
                if (($part['type'] ?? '') === 'image_url') {
                    return $this->parseDataUrl($part['image_url']['url'] ?? '');
                }
            }
        }

        // Try to extract base64 image from text content
        if (is_string($content) && preg_match('/data:(image\/[a-z]+);base64,([A-Za-z0-9+\/=]+)/', $content, $matches)) {
            return [
                'media_type' => $matches[1],
                'data' => $matches[2],
            ];
        }

        return null;
    }

    /**
     * Parse a data URL into components.
     *
     * @return array{data: string, media_type: string}|null
     */
    private function parseDataUrl(string $url): ?array
    {
        if (preg_match('/^data:(image\/[a-z]+);base64,(.+)$/', $url, $matches)) {
            return [
                'media_type' => $matches[1],
                'data' => $matches[2],
            ];
        }

        return null;
    }

    /**
     * Store generated image to disk and create thumbnail.
     *
     * @return array{file_path: string, thumbnail_path: string}
     */
    public function storeImage(string $base64Data, string $mediaType, Asset $asset): array
    {
        $extension = match ($mediaType) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => 'png',
        };

        $teamId = $asset->team_id;
        $filename = Str::uuid().'.'.$extension;
        $filePath = "teams/{$teamId}/generated/{$filename}";
        $thumbPath = "teams/{$teamId}/generated/thumbs/{$filename}";

        $decoded = base64_decode($base64Data);
        Storage::disk('local')->put($filePath, $decoded);

        // Generate thumbnail
        try {
            $manager = ImageManager::gd();
            $image = $manager->read($decoded);
            $image->cover(400, 300);
            $thumbData = $image->encodeByMediaType($mediaType)->toString();
            Storage::disk('local')->put($thumbPath, $thumbData);
        } catch (\Throwable $e) {
            Log::warning('Thumbnail generation failed for generated image', ['error' => $e->getMessage()]);
            $thumbPath = $filePath; // Fallback to original
        }

        return [
            'file_path' => $filePath,
            'thumbnail_path' => $thumbPath,
        ];
    }

    /**
     * Promote a generated image preview to a full revision asset.
     */
    public function promoteToRevision(GeneratedImage $generatedImage, User $user): Asset
    {
        if (! $generatedImage->isComplete()) {
            throw new \RuntimeException('Cannot promote an incomplete generated image');
        }

        if ($generatedImage->isPromoted()) {
            throw new \RuntimeException('This generated image has already been promoted');
        }

        $originalAsset = $generatedImage->asset;

        // Copy file to standard asset path
        $teamId = $originalAsset->team_id;
        $extension = pathinfo($generatedImage->file_path, PATHINFO_EXTENSION);
        $filename = Str::uuid().'.'.$extension;
        $newFilePath = "teams/{$teamId}/{$filename}";
        $newThumbPath = "teams/{$teamId}/thumbs/{$filename}";

        Storage::disk('local')->copy($generatedImage->file_path, $newFilePath);

        if ($generatedImage->thumbnail_path && $generatedImage->thumbnail_path !== $generatedImage->file_path) {
            Storage::disk('local')->copy($generatedImage->thumbnail_path, $newThumbPath);
        } else {
            $newThumbPath = $newFilePath;
        }

        $newAsset = Asset::create([
            'team_id' => $teamId,
            'user_id' => $user->id,
            'parent_asset_id' => $originalAsset->id,
            'name' => ($originalAsset->name ?? 'Asset').' (AI Improved)',
            'type' => 'image',
            'file_path' => $newFilePath,
            'thumbnail_path' => $newThumbPath,
            'status' => 'pending',
            'goal_type' => $originalAsset->goal_type,
            'goal_regions' => $originalAsset->goal_regions,
            'metadata' => [
                'source' => 'ai_generated',
                'generated_image_id' => $generatedImage->id,
                'original_asset_id' => $originalAsset->id,
            ],
        ]);

        $generatedImage->update(['promoted_asset_id' => $newAsset->id]);

        return $newAsset;
    }

    /**
     * Resolve model config from model key.
     *
     * @return array{model_id: string, timeout: int}
     */
    private function resolveModelConfig(string $modelKey): array
    {
        // Try image_generation config first
        $imageGenModels = config('ai-models.image_generation.models', []);

        if (isset($imageGenModels[$modelKey])) {
            // Strip provider prefix for API call
            $slashPos = strpos($modelKey, '/');
            $modelId = $slashPos !== false ? substr($modelKey, $slashPos + 1) : $modelKey;

            return [
                'model_id' => $modelId,
                'timeout' => $imageGenModels[$modelKey]['timeout'] ?? 120,
            ];
        }

        // Fallback: parse as provider/model-id
        $slashPos = strpos($modelKey, '/');
        $modelId = $slashPos !== false ? substr($modelKey, $slashPos + 1) : $modelKey;

        return [
            'model_id' => $modelId,
            'timeout' => 120,
        ];
    }

    private function goalLabel(Asset $asset): ?string
    {
        if (! $asset->hasGoal()) {
            return null;
        }

        $labels = [
            'cta_click' => 'Drive clicks/CTA conversions',
            'whatsapp_lead' => 'Generate WhatsApp leads',
            'form_signup' => 'Drive form signups',
            'awareness' => 'Build brand awareness',
            'engagement' => 'Maximize engagement',
        ];

        return $labels[$asset->goal_type] ?? $asset->goal_type;
    }
}
