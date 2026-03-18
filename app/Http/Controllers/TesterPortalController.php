<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestSession;
use App\Notifications\TestSessionCompleted;
use App\Notifications\TestTargetReached;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TesterPortalController extends Controller
{
    /**
     * Show the test landing page for testers
     */
    public function landing(string $shareToken): Response
    {
        $test = Test::where('share_token', $shareToken)
            ->with('asset')
            ->firstOrFail();

        // Check if test is accessible
        if ($test->status !== 'active') {
            abort(403, 'This test is not currently active.');
        }

        if ($test->isExpired()) {
            abort(403, 'This test has expired.');
        }

        if ($test->hasReachedTargetTesters()) {
            abort(403, 'This test has reached its target number of testers.');
        }

        return Inertia::render('Tester/Landing', [
            'test' => $test,
        ]);
    }

    /**
     * Show the test session page
     */
    public function session(Request $request, string $shareToken): Response
    {
        $test = Test::where('share_token', $shareToken)
            ->with('asset')
            ->firstOrFail();

        // Get session ID from query
        $sessionId = $request->query('session_id');
        if (! $sessionId) {
            abort(400, 'Session ID is required');
        }

        // Verify session exists
        $session = TestSession::findOrFail($sessionId);
        if ($session->test_id !== $test->id) {
            abort(403, 'Invalid session');
        }

        return Inertia::render('Tester/Session', [
            'test' => $test,
            'sessionId' => $session->id,
            'shareToken' => $shareToken,
        ]);
    }

    /**
     * Start a new test session
     */
    public function startSession(Request $request, string $shareToken)
    {
        $test = Test::where('share_token', $shareToken)->firstOrFail();

        // Validate test is still accessible
        if ($test->status !== 'active' || $test->isExpired() || $test->hasReachedTargetTesters()) {
            return response()->json(['error' => 'Test is no longer available'], 403);
        }

        // Create new session
        $session = TestSession::create([
            'test_id' => $test->id,
            'tester_token' => Str::random(64),
            'status' => 'started',
            'device_info' => [
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
                'screen_width' => $request->input('screen_width'),
                'screen_height' => $request->input('screen_height'),
            ],
        ]);

        return response()->json([
            'session_id' => $session->id,
            'tester_token' => $session->tester_token,
        ]);
    }

    /**
     * Complete a test session
     */
    public function completeSession(Request $request, string $shareToken)
    {
        $validated = $request->validate([
            'session_id' => 'required|exists:test_sessions,id',
            'duration_ms' => 'required|integer',
        ]);

        $session = TestSession::findOrFail($validated['session_id']);

        $session->update([
            'status' => 'completed',
            'completed_at' => now(),
            'duration_ms' => $validated['duration_ms'],
        ]);

        // Notify test owner
        $test = $session->test()->with('team.owner')->first();
        if ($test && $test->team && $test->team->owner) {
            $completedCount = $test->completedSessions()->count();
            $owner = $test->team->owner;

            $owner->notify(new TestSessionCompleted($test, $session, $completedCount));

            // Check if target reached
            if ($test->target_testers > 0 && $completedCount >= $test->target_testers) {
                $owner->notify(new TestTargetReached($test));
            }
        }

        return response()->json(['success' => true]);
    }
}
