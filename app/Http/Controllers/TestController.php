<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\EyeFixation;
use App\Models\HeatmapData;
use App\Models\Test;
use App\Services\GazeAnalysisService;
use App\Services\GoalTrackingService;
use App\Services\HeatmapService;
use App\Services\InsightService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TestController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $team = $request->user()->currentTeam;

        $tests = Test::where('team_id', $team->id)
            ->with(['asset', 'sessions'])
            ->withCount('completedSessions')
            ->latest()
            ->paginate(15);

        // Add computed properties
        $tests->getCollection()->transform(function ($test) {
            $test->share_url = $test->share_url;
            $test->progress_percentage = $test->target_testers > 0
                ? round(($test->completed_sessions_count / $test->target_testers) * 100)
                : 0;

            return $test;
        });

        return Inertia::render('Tests/Index', [
            'tests' => $tests,
        ]);
    }

    public function create(Request $request): Response
    {
        $assetId = $request->query('asset_id');
        $asset = null;

        if ($assetId) {
            $asset = Asset::where('team_id', $request->user()->currentTeam->id)
                ->findOrFail($assetId);
        }

        $assets = Asset::where('team_id', $request->user()->currentTeam->id)
            ->latest()
            ->get(['id', 'name', 'type']);

        return Inertia::render('Tests/Create', [
            'asset' => $asset,
            'assets' => $assets,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_testers' => ['required', 'integer', 'min:1', 'max:1000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'settings' => ['nullable', 'array'],
            'settings.duration' => ['nullable', 'integer', 'min:10', 'max:300'],
            'settings.eye_tracking_required' => ['nullable', 'boolean'],
            'settings.survey_questions' => ['nullable', 'array'],
        ]);

        $team = $request->user()->currentTeam;
        $asset = Asset::where('team_id', $team->id)
            ->findOrFail($validated['asset_id']);

        $test = Test::create([
            'asset_id' => $asset->id,
            'team_id' => $team->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'target_testers' => $validated['target_testers'],
            'expires_at' => $validated['expires_at'] ?? null,
            'settings' => $validated['settings'] ?? [],
            'status' => 'draft',
        ]);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Test created successfully.');
    }

    public function show(Test $test): Response
    {
        $this->authorize('view', $test);

        $test->load([
            'asset',
            'sessions' => function ($query) {
                $query->latest()->limit(10);
            },
            'completedSessions',
        ]);

        $test->share_url = $test->share_url;
        $test->progress_percentage = $test->target_testers > 0
            ? round(($test->completedSessions->count() / $test->target_testers) * 100)
            : 0;

        // Load heatmap data
        $heatmaps = HeatmapData::where('test_id', $test->id)
            ->get()
            ->keyBy('type');

        // Build scanpaths (latest 5 completed sessions)
        $latestSessions = $test->completedSessions()
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id']);
        $sessionIds = $latestSessions->pluck('id');

        // Ensure fixations exist for these sessions
        $existing = EyeFixation::whereIn('session_id', $sessionIds)
            ->select('session_id')
            ->distinct()
            ->pluck('session_id');
        $missing = $sessionIds->diff($existing);
        if ($missing->isNotEmpty()) {
            $analyzer = app(GazeAnalysisService::class);
            foreach ($missing as $sid) {
                $analyzer->computeFixationsForSession((int) $sid);
            }
        }

        $scanpaths = EyeFixation::whereIn('session_id', $sessionIds)
            ->orderBy('session_id')
            ->orderBy('seq_index')
            ->get(['session_id', 'x', 'y', 'seq_index', 'duration_ms'])
            ->groupBy('session_id')
            ->map(function ($group, $sid) {
                return [
                    'session_id' => (int) $sid,
                    'fixations' => $group->map(fn ($f) => [
                        'x' => (float) $f->x,
                        'y' => (float) $f->y,
                        'seq_index' => (int) $f->seq_index,
                        'duration_ms' => (int) $f->duration_ms,
                    ])->values(),
                ];
            })
            ->values();

        // Generate insights for each heatmap type
        $insightService = app(InsightService::class);
        $insights = [];
        foreach ($heatmaps as $type => $heatmap) {
            if (! empty($heatmap->data_points)) {
                $insights[$type] = $insightService->generateInsights($heatmap->data_points, $type);
            }
        }

        // Compute goal metrics if asset has goal
        $goalMetrics = null;
        if ($test->asset->hasGoal() && $test->completedSessions->isNotEmpty()) {
            $goalMetrics = app(GoalTrackingService::class)->computeMetrics($test, $test->asset);
        }

        return Inertia::render('Tests/Show', [
            'test' => $test,
            'heatmaps' => $heatmaps,
            'scanpaths' => $scanpaths,
            'insights' => $insights,
            'goalMetrics' => $goalMetrics,
        ]);
    }

    public function edit(Test $test): Response
    {
        $this->authorize('update', $test);

        return Inertia::render('Tests/Edit', [
            'test' => $test,
        ]);
    }

    public function update(Request $request, Test $test): RedirectResponse
    {
        $this->authorize('update', $test);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_testers' => ['required', 'integer', 'min:1', 'max:1000'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $test->update($validated);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Test updated successfully.');
    }

    public function destroy(Test $test): RedirectResponse
    {
        $this->authorize('delete', $test);

        $test->delete();

        return redirect()->route('tests.index')
            ->with('success', 'Test deleted successfully.');
    }

    public function activate(Test $test): RedirectResponse
    {
        $this->authorize('update', $test);

        $test->update(['status' => 'active']);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Test activated. Share the link with testers.');
    }

    public function pause(Test $test): RedirectResponse
    {
        $this->authorize('update', $test);

        $test->update(['status' => 'paused']);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Test paused.');
    }

    public function complete(Test $test): RedirectResponse
    {
        $this->authorize('update', $test);

        $test->update(['status' => 'completed']);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Test completed.');
    }

    public function generateHeatmaps(Test $test, HeatmapService $heatmapService): RedirectResponse
    {
        $this->authorize('view', $test);

        // Generate all heatmap types
        $heatmapService->generateAllForTest($test);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Heatmaps generated successfully.');
    }
}
