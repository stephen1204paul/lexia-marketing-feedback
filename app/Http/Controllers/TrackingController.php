<?php

namespace App\Http\Controllers;

use App\Models\EyeTrackingEvent;
use App\Models\MouseEvent;
use App\Models\TestSession;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    /**
     * Store batched mouse/tracking events
     */
    public function storeEvents(Request $request, string $shareToken)
    {
        $validated = $request->validate([
            'session_id' => 'required|exists:test_sessions,id',
            'events' => 'required|array|max:500',
            'events.*.type' => 'required|in:move,click,scroll,gaze',
            'events.*.x' => 'required|numeric|between:0,1',
            'events.*.y' => 'required|numeric|between:0,1',
            'events.*.timestamp' => 'required|integer|min:0',
            'events.*.confidence' => 'nullable|numeric|between:0,1',
        ]);

        $session = TestSession::findOrFail($validated['session_id']);

        // Verify session belongs to this test
        if ($session->test->share_token !== $shareToken) {
            return response()->json(['error' => 'Invalid session'], 403);
        }

        // Separate eye tracking events from mouse events
        $eyeEvents = [];
        $mouseEvents = [];

        foreach ($validated['events'] as $event) {
            if ($event['type'] === 'gaze') {
                $eyeEvents[] = [
                    'session_id' => $session->id,
                    'x' => $event['x'],
                    'y' => $event['y'],
                    'timestamp_ms' => $event['timestamp'],
                    'fixation' => false, // Simple tracking doesn't detect fixations
                    'confidence' => $event['confidence'] ?? 0.5,
                ];
            } else {
                $mouseEvents[] = [
                    'session_id' => $session->id,
                    'event_type' => $event['type'],
                    'x' => $event['x'],
                    'y' => $event['y'],
                    'timestamp_ms' => $event['timestamp'],
                    'element_selector' => $event['target'] ?? null,
                    'scroll_depth' => $event['scroll_depth'] ?? null,
                    'metadata' => isset($event['button']) ? json_encode(['button' => $event['button']]) : null,
                ];
            }
        }

        // Bulk insert
        if (count($eyeEvents) > 0) {
            EyeTrackingEvent::insert($eyeEvents);
        }
        if (count($mouseEvents) > 0) {
            MouseEvent::insert($mouseEvents);
        }

        return response()->json([
            'success' => true,
            'received' => count($validated['events']),
        ]);
    }
}
