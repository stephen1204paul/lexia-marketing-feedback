<?php

namespace App\Jobs;

use App\Models\Asset;
use App\Services\ScreenshotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateScreenshot implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $timeout = 120;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Asset $asset
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ScreenshotService $screenshotService): void
    {
        // Mark as processing
        $this->asset->update(['status' => 'processing']);

        // Capture screenshot
        $success = $screenshotService->captureFromUrl($this->asset);

        if (! $success) {
            // Job will be retried automatically if it hasn't exceeded max tries
            $this->fail('Failed to capture screenshot');

            return;
        }

        // Auto-analyze if team setting is enabled
        $this->asset->refresh();
        if ($this->asset->team && $this->asset->team->auto_analyze_on_upload) {
            AnalyzeAsset::dispatch($this->asset);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        // Mark asset as failed after all retries
        $this->asset->update([
            'status' => 'failed',
            'metadata' => array_merge($this->asset->metadata ?? [], [
                'error' => $exception->getMessage(),
                'failed_at' => now()->toIso8601String(),
            ]),
        ]);
    }
}
