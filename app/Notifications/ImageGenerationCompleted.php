<?php

namespace App\Notifications;

use App\Models\GeneratedImage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ImageGenerationCompleted extends Notification
{
    use Queueable;

    public function __construct(
        public GeneratedImage $generatedImage,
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
        $asset = $this->generatedImage->asset;

        return [
            'type' => 'image_generation_completed',
            'asset_id' => $asset->id,
            'asset_name' => $asset->name,
            'generated_image_id' => $this->generatedImage->id,
            'mode' => $this->generatedImage->mode,
            'message' => "AI-generated image ready for \"{$asset->name}\" — review and promote to revision.",
        ];
    }
}
