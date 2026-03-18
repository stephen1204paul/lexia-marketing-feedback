<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateImprovedImage;
use App\Models\Asset;
use App\Models\GeneratedImage;
use App\Services\ImageGenerationService;
use App\Services\ImprovementSuggestionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImageGenerationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Get improvement suggestions for an asset.
     */
    public function suggestions(Asset $asset, ImprovementSuggestionService $service): JsonResponse
    {
        $this->authorize('view', $asset);

        $analysis = $asset->latestAnalysis;

        // Return cached suggestions if available
        if ($analysis && $analysis->improvement_suggestions) {
            return response()->json([
                'suggestions' => $analysis->improvement_suggestions,
            ]);
        }

        // Generate and cache
        if ($analysis && $analysis->isComplete() && $asset->hasGoal()) {
            $suggestions = $service->generateAndCache($asset, $analysis);

            return response()->json([
                'suggestions' => $suggestions,
            ]);
        }

        return response()->json([
            'suggestions' => [],
        ]);
    }

    /**
     * Generate an improved version of an asset.
     */
    public function generate(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:full_redesign,edit_region'],
            'custom_prompt' => ['nullable', 'string', 'max:500'],
        ]);

        // Must have a goal
        if (! $asset->hasGoal()) {
            return redirect()->route('assets.show', $asset)
                ->with('error', 'Asset must have a goal configured before generating improvements.');
        }

        // Must have a completed analysis
        $analysis = $asset->latestAnalysis;

        if (! $analysis || ! $analysis->isComplete()) {
            return redirect()->route('assets.show', $asset)
                ->with('error', 'Asset must have a completed analysis before generating improvements.');
        }

        $model = config('ai-models.image_generation.default');

        // Build the prompt
        $suggestions = $analysis->improvement_suggestions ?? [];
        $customPrompt = $validated['custom_prompt'] ?? '';

        $service = app(ImageGenerationService::class);

        if ($validated['mode'] === 'edit_region') {
            $promptText = $service->buildEditRegionPrompt($asset, $analysis, $suggestions, $customPrompt);
        } else {
            $promptText = $service->buildFullRedesignPrompt($asset, $analysis, $suggestions, $customPrompt);
        }

        $generatedImage = GeneratedImage::create([
            'asset_id' => $asset->id,
            'analysis_id' => $analysis->id,
            'user_id' => $request->user()->id,
            'mode' => $validated['mode'],
            'status' => 'queued',
            'prompt' => $promptText,
            'model' => $model,
        ]);

        GenerateImprovedImage::dispatch($generatedImage);

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Image generation started. You\'ll be notified when it\'s ready.');
    }

    /**
     * Promote a generated image to a revision asset.
     */
    public function promote(Request $request, GeneratedImage $generatedImage): RedirectResponse
    {
        $this->authorize('update', $generatedImage->asset);

        if (! $generatedImage->isComplete()) {
            return redirect()->route('assets.show', $generatedImage->asset)
                ->with('error', 'Cannot promote an incomplete generated image.');
        }

        if ($generatedImage->isPromoted()) {
            return redirect()->route('assets.show', $generatedImage->promoted_asset_id)
                ->with('info', 'This image has already been promoted to a revision.');
        }

        $service = app(ImageGenerationService::class);
        $newAsset = $service->promoteToRevision($generatedImage, $request->user());

        return redirect()->route('assets.show', $newAsset)
            ->with('success', 'Generated image promoted to revision asset.');
    }
}
