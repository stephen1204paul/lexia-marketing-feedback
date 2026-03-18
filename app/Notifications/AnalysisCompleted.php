<?php

namespace App\Notifications;

use App\Models\Analysis;
use App\Models\Asset;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AnalysisCompleted extends Notification
{
    use Queueable;

    public function __construct(
        public Asset $asset,
        public Analysis $analysis,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'analysis_completed',
            'asset_id' => $this->asset->id,
            'asset_name' => $this->asset->name,
            'analysis_id' => $this->analysis->id,
            'score' => $this->analysis->overall_score,
            'model' => $this->analysis->model,
            'message' => "Analysis complete for \"{$this->asset->name}\" — scored {$this->analysis->overall_score}/100",
        ];
    }
}
