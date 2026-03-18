<?php

namespace App\Notifications;

use App\Models\Test;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TestTargetReached extends Notification
{
    use Queueable;

    public function __construct(
        public Test $test,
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
            'type' => 'target_reached',
            'test_id' => $this->test->id,
            'test_name' => $this->test->name,
            'target_testers' => $this->test->target_testers,
            'message' => "Test \"{$this->test->name}\" reached its target of {$this->test->target_testers} testers! Generate heatmaps to see results.",
        ];
    }
}
