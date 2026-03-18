<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\EyeFixation;
use App\Models\MouseEvent;
use App\Models\Test;

class GoalTrackingService
{
    /**
     * Compute full goal metrics bundle for a test + asset combination.
     *
     * @return array{click_through_rate: float, attention_rate: float, time_to_first_fixation: ?float, fixation_durations: array, goal_score: int}
     */
    public function computeMetrics(Test $test, Asset $asset): array
    {
        $regions = $asset->goal_regions ?? [];

        if (empty($regions)) {
            return [
                'click_through_rate' => 0.0,
                'attention_rate' => 0.0,
                'time_to_first_fixation' => null,
                'fixation_durations' => ['inside' => 0.0, 'outside' => 0.0],
                'goal_score' => 0,
            ];
        }

        $metrics = [
            'click_through_rate' => $this->computeClickThroughRate($test, $regions),
            'attention_rate' => $this->computeAttentionRate($test, $regions),
            'time_to_first_fixation' => $this->computeTimeToFirstFixation($test, $regions),
            'fixation_durations' => $this->computeFixationDurations($test, $regions),
        ];

        $metrics['goal_score'] = $this->computeGoalScore($metrics, $asset->goal_type);

        return $metrics;
    }

    /**
     * Sessions with at least one click in goal region / total sessions.
     */
    public function computeClickThroughRate(Test $test, array $regions): float
    {
        $sessionIds = $test->completedSessions()->pluck('id');

        if ($sessionIds->isEmpty()) {
            return 0.0;
        }

        $clicks = MouseEvent::whereIn('session_id', $sessionIds)
            ->where('event_type', 'click')
            ->get(['session_id', 'x', 'y']);

        $sessionsWithGoalClick = $clicks
            ->filter(fn ($click) => $this->isPointInGoalRegions((float) $click->x, (float) $click->y, $regions))
            ->pluck('session_id')
            ->unique()
            ->count();

        return $sessionsWithGoalClick / $sessionIds->count();
    }

    /**
     * Sessions with at least one fixation in goal region / total sessions.
     */
    public function computeAttentionRate(Test $test, array $regions): float
    {
        $sessionIds = $test->completedSessions()->pluck('id');

        if ($sessionIds->isEmpty()) {
            return 0.0;
        }

        $fixations = EyeFixation::whereIn('session_id', $sessionIds)
            ->get(['session_id', 'x', 'y']);

        $sessionsWithGoalFixation = $fixations
            ->filter(fn ($f) => $this->isPointInGoalRegions((float) $f->x, (float) $f->y, $regions))
            ->pluck('session_id')
            ->unique()
            ->count();

        return $sessionsWithGoalFixation / $sessionIds->count();
    }

    /**
     * Average earliest fixation start_ms in goal region across sessions.
     */
    public function computeTimeToFirstFixation(Test $test, array $regions): ?float
    {
        $sessionIds = $test->completedSessions()->pluck('id');

        if ($sessionIds->isEmpty()) {
            return null;
        }

        $fixations = EyeFixation::whereIn('session_id', $sessionIds)
            ->orderBy('start_ms')
            ->get(['session_id', 'x', 'y', 'start_ms']);

        $firstFixationPerSession = [];

        foreach ($fixations as $fixation) {
            $sid = $fixation->session_id;

            if (isset($firstFixationPerSession[$sid])) {
                continue;
            }

            if ($this->isPointInGoalRegions((float) $fixation->x, (float) $fixation->y, $regions)) {
                $firstFixationPerSession[$sid] = (float) $fixation->start_ms;
            }
        }

        if (empty($firstFixationPerSession)) {
            return null;
        }

        return array_sum($firstFixationPerSession) / count($firstFixationPerSession);
    }

    /**
     * Average fixation duration inside vs outside goal regions.
     *
     * @return array{inside: float, outside: float}
     */
    public function computeFixationDurations(Test $test, array $regions): array
    {
        $sessionIds = $test->completedSessions()->pluck('id');

        if ($sessionIds->isEmpty()) {
            return ['inside' => 0.0, 'outside' => 0.0];
        }

        $fixations = EyeFixation::whereIn('session_id', $sessionIds)
            ->get(['x', 'y', 'duration_ms']);

        $insideDurations = [];
        $outsideDurations = [];

        foreach ($fixations as $f) {
            if ($this->isPointInGoalRegions((float) $f->x, (float) $f->y, $regions)) {
                $insideDurations[] = (float) $f->duration_ms;
            } else {
                $outsideDurations[] = (float) $f->duration_ms;
            }
        }

        return [
            'inside' => count($insideDurations) > 0 ? array_sum($insideDurations) / count($insideDurations) : 0.0,
            'outside' => count($outsideDurations) > 0 ? array_sum($outsideDurations) / count($outsideDurations) : 0.0,
        ];
    }

    /**
     * Compute a weighted 0-100 goal score. Weights vary by goal type.
     */
    public function computeGoalScore(array $metrics, string $goalType): int
    {
        $weights = match ($goalType) {
            'cta_click', 'whatsapp_lead', 'form_signup' => [
                'click_through_rate' => 0.50,
                'attention_rate' => 0.30,
                'time_to_first_fixation' => 0.20,
            ],
            'awareness' => [
                'attention_rate' => 0.50,
                'fixation_duration_ratio' => 0.30,
                'time_to_first_fixation' => 0.20,
            ],
            default => [
                'click_through_rate' => 0.30,
                'attention_rate' => 0.40,
                'time_to_first_fixation' => 0.30,
            ],
        };

        $score = 0.0;

        if (isset($weights['click_through_rate'])) {
            $score += min($metrics['click_through_rate'], 1.0) * 100 * $weights['click_through_rate'];
        }

        if (isset($weights['attention_rate'])) {
            $score += min($metrics['attention_rate'], 1.0) * 100 * $weights['attention_rate'];
        }

        if (isset($weights['time_to_first_fixation'])) {
            $ttff = $metrics['time_to_first_fixation'];
            // Lower is better: 0ms = 100, 5000ms+ = 0
            $ttffScore = $ttff !== null ? max(0, 100 - ($ttff / 50)) : 0;
            $score += $ttffScore * $weights['time_to_first_fixation'];
        }

        if (isset($weights['fixation_duration_ratio'])) {
            $inside = $metrics['fixation_durations']['inside'] ?? 0;
            $outside = $metrics['fixation_durations']['outside'] ?? 0;
            $ratio = ($inside + $outside) > 0 ? $inside / ($inside + $outside) : 0;
            $score += $ratio * 100 * $weights['fixation_duration_ratio'];
        }

        return (int) round(min(100, max(0, $score)));
    }

    /**
     * Bounding-box hit test: is point (x, y) inside any goal region?
     */
    public function isPointInGoalRegions(float $x, float $y, array $regions): bool
    {
        foreach ($regions as $region) {
            $rx = (float) ($region['x'] ?? 0);
            $ry = (float) ($region['y'] ?? 0);
            $rw = (float) ($region['width'] ?? 0);
            $rh = (float) ($region['height'] ?? 0);

            if ($x >= $rx && $x <= ($rx + $rw) && $y >= $ry && $y <= ($ry + $rh)) {
                return true;
            }
        }

        return false;
    }
}
