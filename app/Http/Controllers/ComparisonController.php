<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\HeatmapData;
use App\Models\TestSession;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonController extends Controller
{
    use AuthorizesRequests;

    public function show(Asset $asset): Response
    {
        $this->authorize('view', $asset);

        $asset->load(['tests.completedSessions']);

        // Get latest complete AI analysis with feedback items
        $aiAnalysis = $asset->analyses()
            ->where('type', 'ai_prediction')
            ->where('status', 'complete')
            ->with('feedbackItems')
            ->latest()
            ->first();

        // Get all heatmap data across tests for this asset
        $testIds = $asset->tests->pluck('id');
        $heatmaps = HeatmapData::whereIn('test_id', $testIds)
            ->get()
            ->keyBy('type');

        // Real data engagement metrics
        $totalSessions = 0;
        $totalDuration = 0;
        $avgCalibration = 0;

        if ($testIds->isNotEmpty()) {
            $sessions = TestSession::whereIn('test_id', $testIds)
                ->where('status', 'completed')
                ->get(['duration_ms', 'calibration_accuracy']);

            $totalSessions = $sessions->count();
            $totalDuration = $totalSessions > 0
                ? (int) round($sessions->avg('duration_ms'))
                : 0;
            $avgCalibration = $totalSessions > 0
                ? round($sessions->avg('calibration_accuracy'), 2)
                : 0;
        }

        $realDataStats = [
            'total_sessions' => $totalSessions,
            'avg_duration_ms' => $totalDuration,
            'avg_calibration' => $avgCalibration,
            'heatmap_types' => $heatmaps->keys(),
        ];

        return Inertia::render('Assets/Comparison', [
            'asset' => $asset,
            'assetUrl' => $asset->url,
            'aiAnalysis' => $aiAnalysis,
            'heatmaps' => $heatmaps,
            'realDataStats' => $realDataStats,
        ]);
    }
}
