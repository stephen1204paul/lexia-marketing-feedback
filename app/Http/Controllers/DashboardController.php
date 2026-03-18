<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\Test;
use App\Models\TestSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $team = $request->user()->currentTeam;

        $stats = [
            'total_assets' => Asset::where('team_id', $team->id)->count(),
            'assets_by_status' => Asset::where('team_id', $team->id)
                ->selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status'),
            'active_tests' => Test::where('team_id', $team->id)->where('status', 'active')->count(),
            'total_tests' => Test::where('team_id', $team->id)->count(),
            'completed_sessions' => TestSession::whereHas('test', fn ($q) => $q->where('team_id', $team->id))
                ->where('status', 'completed')
                ->count(),
            'total_sessions' => TestSession::whereHas('test', fn ($q) => $q->where('team_id', $team->id))->count(),
            'avg_score' => (int) Analysis::whereHas('asset', fn ($q) => $q->where('team_id', $team->id))
                ->where('status', 'complete')
                ->avg('overall_score'),
            'total_analyses' => Analysis::whereHas('asset', fn ($q) => $q->where('team_id', $team->id))
                ->where('status', 'complete')
                ->count(),
        ];

        $recentAssets = Asset::where('team_id', $team->id)
            ->with('latestAnalysis')
            ->latest()
            ->limit(5)
            ->get();

        $recentTests = Test::where('team_id', $team->id)
            ->withCount('completedSessions')
            ->latest()
            ->limit(5)
            ->get();

        // Smart prompts (Hooked triggers)
        $prompts = [];

        $unanalyzedCount = Asset::where('team_id', $team->id)
            ->where('status', 'pending')
            ->count();
        if ($unanalyzedCount > 0) {
            $prompts[] = [
                'type' => 'unanalyzed',
                'message' => "You have {$unanalyzedCount} asset".($unanalyzedCount > 1 ? 's' : '').' waiting for analysis.',
                'action_label' => 'View Assets',
                'action_url' => route('assets.index'),
            ];
        }

        $lowScoreAssets = Asset::where('team_id', $team->id)
            ->whereHas('latestAnalysis', fn ($q) => $q->where('overall_score', '<', 50)->where('status', 'complete'))
            ->whereDoesntHave('tests')
            ->with('latestAnalysis')
            ->limit(3)
            ->get();
        foreach ($lowScoreAssets as $asset) {
            $prompts[] = [
                'type' => 'low_score',
                'message' => "\"{$asset->name}\" scored {$asset->latestAnalysis->overall_score} — create a test to validate with real users.",
                'action_label' => 'Create Test',
                'action_url' => route('tests.create', ['asset_id' => $asset->id]),
            ];
        }

        $testsWithoutHeatmaps = Test::where('team_id', $team->id)
            ->where('status', 'completed')
            ->whereDoesntHave('heatmapData')
            ->limit(3)
            ->get();
        foreach ($testsWithoutHeatmaps as $test) {
            $prompts[] = [
                'type' => 'generate_heatmaps',
                'message' => "Test \"{$test->name}\" is complete — generate heatmaps to see results.",
                'action_label' => 'Generate Heatmaps',
                'action_url' => route('tests.show', $test->id),
            ];
        }

        // Score trend: latest 10 analysis scores for the team (chronological)
        $scoreTrend = Analysis::whereHas('asset', fn ($q) => $q->where('team_id', $team->id))
            ->where('status', 'complete')
            ->whereNotNull('overall_score')
            ->orderBy('created_at')
            ->limit(20)
            ->pluck('overall_score')
            ->values()
            ->toArray();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentAssets' => $recentAssets,
            'recentTests' => $recentTests,
            'prompts' => $prompts,
            'scoreTrend' => $scoreTrend,
        ]);
    }
}
