<?php

namespace App\Services;

use App\Models\Asset;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class ScreenshotService
{
    public function __construct(
        protected AssetService $assetService
    ) {}

    /**
     * Capture a screenshot from a URL and store it
     */
    public function captureFromUrl(Asset $asset): bool
    {
        if (! $asset->original_url) {
            return false;
        }

        try {
            // Generate unique filename
            $filename = 'screenshots/'.uniqid().'_'.time().'.png';
            $thumbnailFilename = 'thumbnails/'.uniqid().'_'.time().'.png';

            $tempPath = storage_path('app/temp/'.basename($filename));
            $tempThumbPath = storage_path('app/temp/'.basename($thumbnailFilename));

            // Ensure temp directory exists
            if (! file_exists(dirname($tempPath))) {
                mkdir(dirname($tempPath), 0755, true);
            }

            // Capture full screenshot
            Browsershot::url($asset->original_url)
                ->setNodeBinary(config('services.browsershot.node_binary', '/usr/local/bin/node'))
                ->setNpmBinary(config('services.browsershot.npm_binary', '/usr/local/bin/npm'))
                ->windowSize(1920, 1080)
                ->waitUntilNetworkIdle()
                ->save($tempPath);

            // Create thumbnail
            Browsershot::url($asset->original_url)
                ->setNodeBinary(config('services.browsershot.node_binary', '/usr/local/bin/node'))
                ->setNpmBinary(config('services.browsershot.npm_binary', '/usr/local/bin/npm'))
                ->windowSize(800, 600)
                ->waitUntilNetworkIdle()
                ->save($tempThumbPath);

            // Upload to storage
            Storage::disk('public')->put($filename, file_get_contents($tempPath));
            Storage::disk('public')->put($thumbnailFilename, file_get_contents($tempThumbPath));

            // Update asset
            $asset->update([
                'file_path' => $filename,
                'thumbnail_path' => $thumbnailFilename,
                'status' => 'pending',
                'metadata' => array_merge($asset->metadata ?? [], [
                    'screenshot_captured_at' => now()->toIso8601String(),
                    'viewport' => ['width' => 1920, 'height' => 1080],
                ]),
            ]);

            // Cleanup temp files
            @unlink($tempPath);
            @unlink($tempThumbPath);

            return true;
        } catch (\Exception $e) {
            // Log error and mark asset as failed
            \Log::error('Screenshot capture failed', [
                'asset_id' => $asset->id,
                'url' => $asset->original_url,
                'error' => $e->getMessage(),
            ]);

            $asset->update(['status' => 'failed']);

            return false;
        }
    }

    /**
     * Retry screenshot capture for a failed asset
     */
    public function retry(Asset $asset): bool
    {
        if ($asset->type !== 'url') {
            return false;
        }

        $this->assetService->updateStatus($asset, 'processing');

        return $this->captureFromUrl($asset);
    }
}
