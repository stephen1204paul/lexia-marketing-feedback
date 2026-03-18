<?php

namespace App\Jobs;

use App\Models\GeneratedImage;
use App\Notifications\ImageGenerationCompleted;
use App\Services\ImageGenerationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateImprovedImage implements ShouldQueue
{
    use Queueable;

    public $tries = 2;

    public $timeout = 180;

    /** @var array<int, int> */
    public $backoff = [15, 60];

    public function __construct(
        public GeneratedImage $generatedImage,
    ) {}

    public function handle(ImageGenerationService $service): void
    {
        $service->generate($this->generatedImage);

        // Notify the user
        $this->generatedImage->loadMissing(['asset', 'user']);

        if ($this->generatedImage->user) {
            $this->generatedImage->user->notify(
                new ImageGenerationCompleted($this->generatedImage)
            );
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->generatedImage->update([
            'status' => 'failed',
            'metadata' => array_merge($this->generatedImage->metadata ?? [], [
                'error' => $exception->getMessage(),
                'failed_at' => now()->toIso8601String(),
            ]),
        ]);
    }
}
