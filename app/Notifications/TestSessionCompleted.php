<?php

namespace App\Notifications;

use App\Models\Test;
use App\Models\TestSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TestSessionCompleted extends Notification
{
    use Queueable;

    public function __construct(
        public Test $test,
        public TestSession $session,
        public int $completedCount,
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
            'type' => 'session_completed',
            'test_id' => $this->test->id,
            'test_name' => $this->test->name,
            'session_id' => $this->session->id,
            'completed_count' => $this->completedCount,
            'target_testers' => $this->test->target_testers,
            'message' => "Tester completed session for \"{$this->test->name}\" ({$this->completedCount}/{$this->test->target_testers})",
        ];
    }
}
