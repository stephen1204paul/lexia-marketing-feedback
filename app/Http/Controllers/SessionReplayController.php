<?php

namespace App\Http\Controllers;

use App\Models\EyeFixation;
use App\Models\EyeTrackingEvent;
use App\Models\MouseEvent;
use App\Models\TestSession;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class SessionReplayController extends Controller
{
    use AuthorizesRequests;

    public function show(TestSession $session): Response
    {
        $test = $session->test()->with('asset')->firstOrFail();
        $this->authorize('view', $test);

        $session->load('test.asset');

        return Inertia::render('Tests/SessionReplay', [
            'session' => $session,
            'test' => $test,
            'assetUrl' => $test->asset->url,
        ]);
    }

    public function events(TestSession $session): JsonResponse
    {
        $test = $session->test()->firstOrFail();
        $this->authorize('view', $test);

        $eyeEvents = EyeTrackingEvent::where('session_id', $session->id)
            ->orderBy('timestamp_ms')
            ->get(['x', 'y', 'timestamp_ms', 'confidence', 'fixation'])
            ->map(fn ($e) => [
                'type' => 'gaze',
                'x' => (float) $e->x,
                'y' => (float) $e->y,
                't' => (int) $e->timestamp_ms,
                'confidence' => (float) $e->confidence,
                'fixation' => (bool) $e->fixation,
            ]);

        $mouseEvents = MouseEvent::where('session_id', $session->id)
            ->orderBy('timestamp_ms')
            ->get(['event_type', 'x', 'y', 'timestamp_ms', 'scroll_depth'])
            ->map(fn ($e) => [
                'type' => $e->event_type,
                'x' => (float) $e->x,
                'y' => (float) $e->y,
                't' => (int) $e->timestamp_ms,
                'scroll_depth' => $e->scroll_depth ? (float) $e->scroll_depth : null,
            ]);

        $fixations = EyeFixation::where('session_id', $session->id)
            ->orderBy('seq_index')
            ->get(['seq_index', 'x', 'y', 'start_ms', 'end_ms', 'duration_ms'])
            ->map(fn ($f) => [
                'seq' => (int) $f->seq_index,
                'x' => (float) $f->x,
                'y' => (float) $f->y,
                'start' => (int) $f->start_ms,
                'end' => (int) $f->end_ms,
                'duration' => (int) $f->duration_ms,
            ]);

        // Merge and sort all events by timestamp
        $timeline = $eyeEvents
            ->concat($mouseEvents)
            ->sortBy('t')
            ->values();

        $duration = $session->duration_ms ?? ($timeline->isNotEmpty() ? $timeline->last()['t'] : 0);

        return response()->json([
            'timeline' => $timeline,
            'fixations' => $fixations,
            'duration' => $duration,
            'event_counts' => [
                'gaze' => $eyeEvents->count(),
                'mouse' => $mouseEvents->count(),
                'fixations' => $fixations->count(),
            ],
        ]);
    }
}
