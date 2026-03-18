<?php

namespace App\Services;

use App\Models\EyeFixation;
use App\Models\EyeTrackingEvent;
use App\Models\HeatmapData;
use App\Models\MouseEvent;
use App\Models\Test;

class HeatmapService
{
    /**
     * Generate heatmap data for a test
     */
    public function generateForTest(Test $test, string $type = 'mouse_move'): HeatmapData
    {
        // Get all completed sessions for this test
        $sessions = $test->completedSessions()->pluck('id');

        $gridSize = 50;
        $grid = array_fill(0, $gridSize * $gridSize, 0.0); // flattened grid
        $totalEvents = 0;
        $maxIntensity = 0.0;
        $metadata = ['grid_size' => $gridSize];

        if ($type === 'eye_gaze') {
            $events = EyeTrackingEvent::whereIn('session_id', $sessions)->get(['x', 'y']);
            $totalEvents = $events->count();
            foreach ($events as $e) {
                $idx = $this->normalizeToGrid((float) $e->x, (float) $e->y, $gridSize);
                $grid[$idx] += 1;
                $maxIntensity = max($maxIntensity, $grid[$idx]);
            }
        } elseif ($type === 'fixation') {
            // Ensure fixations exist for sessions; compute for sessions missing entries
            $existingCounts = EyeFixation::whereIn('session_id', $sessions)
                ->select('session_id')
                ->distinct()
                ->pluck('session_id');

            $missing = $sessions->diff($existingCounts);
            if ($missing->isNotEmpty()) {
                $analyzer = app(GazeAnalysisService::class);
                foreach ($missing as $sid) {
                    $analyzer->computeFixationsForSession((int) $sid);
                }
            }

            // Aggregate fixations weighted by duration
            $fixations = EyeFixation::whereIn('session_id', $sessions)->get(['x', 'y', 'duration_ms', 'seq_index']);
            $totalEvents = $fixations->count();

            // Prepare ordinal grids for first K fixations
            $ordinalK = 5;
            $ordinalGrids = [];
            for ($k = 1; $k <= $ordinalK; $k++) {
                $ordinalGrids[$k] = array_fill(0, $gridSize * $gridSize, 0.0);
            }

            foreach ($fixations as $f) {
                $idx = $this->normalizeToGrid((float) $f->x, (float) $f->y, $gridSize);
                $weight = max(1.0, $f->duration_ms / 100.0); // 100ms unit weight
                $grid[$idx] += $weight;
                if ($f->seq_index >= 1 && $f->seq_index <= $ordinalK) {
                    $ordinalGrids[$f->seq_index][$idx] += $weight;
                }
                $maxIntensity = max($maxIntensity, $grid[$idx]);
            }

            $metadata['ordinal_grids'] = $ordinalGrids;
        } else {
            // Map mouse event type
            $eventType = match ($type) {
                'click' => 'click',
                'scroll' => 'scroll',
                default => 'move',
            };

            $events = MouseEvent::whereIn('session_id', $sessions)
                ->where('event_type', $eventType)
                ->get(['x', 'y']);
            $totalEvents = $events->count();

            foreach ($events as $e) {
                $idx = $this->normalizeToGrid((float) $e->x, (float) $e->y, $gridSize);
                $grid[$idx] += 1;
                $maxIntensity = max($maxIntensity, $grid[$idx]);
            }
        }

        // Store or update heatmap data
        $heatmap = HeatmapData::updateOrCreate(
            ['test_id' => $test->id, 'type' => $type],
            [
                'data_points' => $grid,
                'session_count' => $sessions->count(),
                'generated_at' => now(),
                'metadata' => array_merge($metadata, [
                    'total_events' => $totalEvents,
                    'max_intensity' => $maxIntensity,
                ]),
            ]
        );

        return $heatmap;
    }

    /**
     * Generate all heatmap types for a test
     */
    public function generateAllForTest(Test $test): array
    {
        $heatmaps = [
            'mouse_move' => $this->generateForTest($test, 'mouse_move'),
            'click' => $this->generateForTest($test, 'click'),
            'scroll' => $this->generateForTest($test, 'scroll'),
        ];

        // Add eye gaze/fixation if available
        $sessionIds = $test->completedSessions()->pluck('id');
        $hasEyeTracking = EyeTrackingEvent::whereIn('session_id', $sessionIds)->exists();
        if ($hasEyeTracking) {
            $heatmaps['eye_gaze'] = $this->generateForTest($test, 'eye_gaze');
            $heatmaps['fixation'] = $this->generateForTest($test, 'fixation');
        }

        return $heatmaps;
    }

    private function normalizeToGrid(float $x, float $y, int $gridSize): int
    {
        $gx = min((int) ($x * $gridSize), $gridSize - 1);
        $gy = min((int) ($y * $gridSize), $gridSize - 1);

        return $gy * $gridSize + $gx;
    }

    /**
     * Get heatmap data for display
     */
    public function getHeatmapData(Test $test, string $type = 'mouse_move'): ?array
    {
        $heatmap = HeatmapData::where('test_id', $test->id)
            ->where('type', $type)
            ->first();

        if (! $heatmap) {
            return null;
        }

        return [
            'type' => $heatmap->type,
            'data' => $heatmap->data_points,
            'session_count' => $heatmap->session_count,
            'generated_at' => $heatmap->generated_at->toIso8601String(),
            'metadata' => $heatmap->metadata,
        ];
    }
}
