<?php

namespace App\Jobs;

use App\Models\Asset;
use App\Services\AiAnalysisService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnalyzeAsset implements ShouldQueue
{
    use Queueable;

    public $tries = 2;

    public $timeout = 120;

    /** @var array<int, int> */
    public $backoff = [10, 30];

    public function __construct(
        public Asset $asset,
        public ?string $model = null,
    ) {}

    public function handle(AiAnalysisService $service): void
    {
        $service->analyze($this->asset, $this->model);
    }

    public function failed(\Throwable $exception): void
    {
        $this->asset->update([
            'status' => 'failed',
            'metadata' => array_merge($this->asset->metadata ?? [], [
                'error' => $exception->getMessage(),
                'failed_at' => now()->toIso8601String(),
            ]),
        ]);
    }
}
