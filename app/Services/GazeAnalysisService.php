<?php

namespace App\Services;

use App\Models\EyeFixation;
use App\Models\EyeTrackingEvent;
use Illuminate\Support\Facades\DB;

class GazeAnalysisService
{
    public function computeFixationsForSession(int $sessionId, array $opts = []): array
    {
        $windowMs = (int) ($opts['window_ms'] ?? 200);
        $minDurationMs = (int) ($opts['min_duration_ms'] ?? 100);
        $dispersionThreshold = (float) ($opts['dispersion_threshold'] ?? 0.05); // normalized
        $confidenceMin = (float) ($opts['confidence_min'] ?? 0.5);

        $samples = EyeTrackingEvent::query()
            ->where('session_id', $sessionId)
            ->where('confidence', '>=', $confidenceMin)
            ->orderBy('timestamp_ms')
            ->get(['x', 'y', 'timestamp_ms', 'confidence']);

        if ($samples->isEmpty()) {
            // Clear any previous fixations for this session
            EyeFixation::where('session_id', $sessionId)->delete();

            return [];
        }

        $fixations = [];
        $start = 0; // index of window start
        $seq = 1;

        $count = $samples->count();
        $xs = [];
        $ys = [];

        for ($end = 0; $end < $count; $end++) {
            $xs[] = $samples[$end]->x;
            $ys[] = $samples[$end]->y;

            // shrink start to respect temporal window
            while ($samples[$end]->timestamp_ms - $samples[$start]->timestamp_ms > $windowMs) {
                array_shift($xs);
                array_shift($ys);
                $start++;
            }

            $dispersion = (max($xs) - min($xs)) + (max($ys) - min($ys));

            if ($dispersion > $dispersionThreshold) {
                // window is too dispersed; check if preceding window forms a fixation
                $endIdx = $end - 1;
                if ($endIdx >= $start) {
                    $duration = $samples[$endIdx]->timestamp_ms - $samples[$start]->timestamp_ms;
                    if ($duration >= $minDurationMs) {
                        // compute centroid in the stable window
                        $winXs = array_slice($xs, 0, count($xs) - 1); // exclude current sample that broke dispersion
                        $winYs = array_slice($ys, 0, count($ys) - 1);
                        if (! empty($winXs)) {
                            $meanX = array_sum($winXs) / count($winXs);
                            $meanY = array_sum($winYs) / count($winYs);

                            $fixations[] = [
                                'session_id' => $sessionId,
                                'seq_index' => $seq++,
                                'x' => round($meanX, 4),
                                'y' => round($meanY, 4),
                                'start_ms' => $samples[$start]->timestamp_ms,
                                'end_ms' => $samples[$endIdx]->timestamp_ms,
                                'duration_ms' => $duration,
                                'dispersion' => round($dispersion, 4),
                                'avg_confidence' => round($samples->slice($start, $endIdx - $start + 1)->avg('confidence'), 2),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                }
                // reset window to start at current index
                $start = $end;
                $xs = [$samples[$end]->x];
                $ys = [$samples[$end]->y];
            }
        }

        // Check trailing window
        if ($start < $count - 1) {
            $duration = $samples[$count - 1]->timestamp_ms - $samples[$start]->timestamp_ms;
            if ($duration >= $minDurationMs) {
                $meanX = array_sum($xs) / count($xs);
                $meanY = array_sum($ys) / count($ys);
                $fixations[] = [
                    'session_id' => $sessionId,
                    'seq_index' => $seq++,
                    'x' => round($meanX, 4),
                    'y' => round($meanY, 4),
                    'start_ms' => $samples[$start]->timestamp_ms,
                    'end_ms' => $samples[$count - 1]->timestamp_ms,
                    'duration_ms' => $duration,
                    'dispersion' => round((max($xs) - min($xs)) + (max($ys) - min($ys)), 4),
                    'avg_confidence' => round($samples->slice($start)->avg('confidence'), 2),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::transaction(function () use ($sessionId, $fixations) {
            EyeFixation::where('session_id', $sessionId)->delete();
            if (! empty($fixations)) {
                EyeFixation::insert($fixations);
            }
        });

        return $fixations;
    }
}
