<?php

namespace App\Services;

class InsightService
{
    /**
     * Generate textual insights from a 50x50 grid heatmap.
     *
     * @param  array<int, float>  $grid  Flattened 50x50 grid of intensity values
     * @param  string  $type  Heatmap type (eye_gaze, fixation, mouse_move, click, scroll)
     * @return array<int, array{title: string, description: string, severity: string}>
     */
    public function generateInsights(array $grid, string $type, int $gridSize = 50): array
    {
        $insights = [];
        $total = array_sum($grid);

        if ($total <= 0) {
            return [['title' => 'No data', 'description' => 'No events recorded for this heatmap type.', 'severity' => 'info']];
        }

        // Quadrant analysis
        $quadrants = $this->analyzeQuadrants($grid, $gridSize, $total);
        $insights[] = $this->quadrantInsight($quadrants, $type);

        // Hotspot identification
        $hotspots = $this->findHotspots($grid, $gridSize, $total);
        if (count($hotspots) > 0) {
            $insights[] = $this->hotspotInsight($hotspots, $type);
        }

        // Concentration analysis
        $concentration = $this->analyzeConcentration($grid, $total);
        $insights[] = $this->concentrationInsight($concentration, $type);

        // Scroll-specific depth insight
        if ($type === 'scroll') {
            $insights[] = $this->scrollDepthInsight($grid, $gridSize);
        }

        return $insights;
    }

    /**
     * @return array{top_left: float, top_right: float, bottom_left: float, bottom_right: float}
     */
    private function analyzeQuadrants(array $grid, int $gridSize, float $total): array
    {
        $half = (int) ($gridSize / 2);
        $quadrants = ['top_left' => 0.0, 'top_right' => 0.0, 'bottom_left' => 0.0, 'bottom_right' => 0.0];

        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                $val = $grid[$y * $gridSize + $x];
                $isTop = $y < $half;
                $isLeft = $x < $half;

                if ($isTop && $isLeft) {
                    $quadrants['top_left'] += $val;
                } elseif ($isTop) {
                    $quadrants['top_right'] += $val;
                } elseif ($isLeft) {
                    $quadrants['bottom_left'] += $val;
                } else {
                    $quadrants['bottom_right'] += $val;
                }
            }
        }

        // Convert to percentages
        foreach ($quadrants as &$v) {
            $v = round(($v / $total) * 100, 1);
        }

        return $quadrants;
    }

    /**
     * @return array{title: string, description: string, severity: string}
     */
    private function quadrantInsight(array $quadrants, string $type): array
    {
        arsort($quadrants);
        $dominant = array_key_first($quadrants);
        $dominantPct = $quadrants[$dominant];
        $labels = [
            'top_left' => 'top-left',
            'top_right' => 'top-right',
            'bottom_left' => 'bottom-left',
            'bottom_right' => 'bottom-right',
        ];

        $label = ucfirst(str_replace('_', ' ', $type));

        if ($dominantPct > 40) {
            return [
                'title' => 'Strong attention bias',
                'description' => "{$label} activity concentrated in the {$labels[$dominant]} quadrant ({$dominantPct}%). Consider placing key CTAs in this area.",
                'severity' => 'high',
            ];
        }

        return [
            'title' => 'Balanced attention distribution',
            'description' => "{$label} activity is relatively evenly distributed across quadrants. Strongest: {$labels[$dominant]} ({$dominantPct}%).",
            'severity' => 'info',
        ];
    }

    /**
     * @return array<int, array{x: float, y: float, intensity: float}>
     */
    private function findHotspots(array $grid, int $gridSize, float $total): array
    {
        $threshold = ($total / count($grid)) * 5; // 5x average intensity
        $hotspots = [];

        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                $val = $grid[$y * $gridSize + $x];
                if ($val >= $threshold) {
                    $hotspots[] = [
                        'x' => round($x / $gridSize, 2),
                        'y' => round($y / $gridSize, 2),
                        'intensity' => $val,
                    ];
                }
            }
        }

        // Sort by intensity descending, take top 5
        usort($hotspots, fn ($a, $b) => $b['intensity'] <=> $a['intensity']);

        return array_slice($hotspots, 0, 5);
    }

    /**
     * @return array{title: string, description: string, severity: string}
     */
    private function hotspotInsight(array $hotspots, string $type): array
    {
        $count = count($hotspots);
        $topSpot = $hotspots[0];
        $posX = (int) ($topSpot['x'] * 100);
        $posY = (int) ($topSpot['y'] * 100);

        return [
            'title' => "{$count} attention hotspot".($count > 1 ? 's' : '').' detected',
            'description' => "The strongest hotspot is at approximately {$posX}% from left, {$posY}% from top. Ensure important content is placed near these high-attention areas.",
            'severity' => 'medium',
        ];
    }

    /**
     * Calculate the Gini coefficient of the grid as a measure of concentration.
     */
    private function analyzeConcentration(array $grid, float $total): float
    {
        $n = count($grid);
        $sorted = $grid;
        sort($sorted);

        $cumulativeSum = 0;
        $giniNumerator = 0;

        foreach ($sorted as $i => $val) {
            $cumulativeSum += $val;
            $giniNumerator += (2 * ($i + 1) - $n - 1) * $val;
        }

        if ($total <= 0 || $n <= 1) {
            return 0;
        }

        return $giniNumerator / ($n * $total);
    }

    /**
     * Generate goal-specific insights from heatmap grid data.
     *
     * @param  array<int, float>  $grid
     * @param  array<int, array{x: float, y: float, width: float, height: float, label: string}>  $goalRegions
     * @return array<int, array{title: string, description: string, severity: string}>
     */
    public function generateGoalInsights(array $grid, array $goalRegions, string $type, int $gridSize = 50): array
    {
        $total = array_sum($grid);

        if ($total <= 0 || empty($goalRegions)) {
            return [];
        }

        $insights = [];

        // Compute grid cells covered by goal regions
        $goalCells = [];
        foreach ($goalRegions as $region) {
            $startCol = (int) floor(($region['x'] ?? 0) * $gridSize);
            $startRow = (int) floor(($region['y'] ?? 0) * $gridSize);
            $endCol = (int) ceil((($region['x'] ?? 0) + ($region['width'] ?? 0)) * $gridSize);
            $endRow = (int) ceil((($region['y'] ?? 0) + ($region['height'] ?? 0)) * $gridSize);

            for ($row = max(0, $startRow); $row < min($gridSize, $endRow); $row++) {
                for ($col = max(0, $startCol); $col < min($gridSize, $endCol); $col++) {
                    $goalCells[] = $row * $gridSize + $col;
                }
            }
        }

        $goalCells = array_unique($goalCells);
        $goalTotal = 0.0;

        foreach ($goalCells as $idx) {
            $goalTotal += $grid[$idx] ?? 0;
        }

        $goalPercent = round(($goalTotal / $total) * 100, 1);
        $typeLabel = ucfirst(str_replace('_', ' ', $type));
        $avgPerCell = $total / count($grid);
        $goalAvgPerCell = count($goalCells) > 0 ? $goalTotal / count($goalCells) : 0;
        $ratio = $avgPerCell > 0 ? round($goalAvgPerCell / $avgPerCell, 1) : 0;

        // Activity percentage insight
        $severity = 'info';
        if ($type === 'click' && $goalPercent < 20) {
            $severity = 'high';
        } elseif ($type === 'eye_gaze' && $goalPercent < 10) {
            $severity = 'high';
        } elseif ($goalPercent < 15) {
            $severity = 'medium';
        }

        $insights[] = [
            'title' => 'Goal region activity',
            'description' => "{$goalPercent}% of {$typeLabel} activity fell within the goal region.",
            'severity' => $severity,
        ];

        // Attention ratio insight
        if ($ratio >= 2.0) {
            $insights[] = [
                'title' => 'Goal region draws strong attention',
                'description' => "Goal region receives {$ratio}x more attention than average. Users are effectively noticing the target area.",
                'severity' => 'info',
            ];
        } elseif ($ratio < 1.0) {
            $insights[] = [
                'title' => 'Goal region underperforming',
                'description' => "Goal region receives {$ratio}x less attention than average. Consider increasing visual prominence.",
                'severity' => 'high',
            ];
        } else {
            $insights[] = [
                'title' => 'Goal region has average attention',
                'description' => "Goal region receives {$ratio}x the average attention. Consider strengthening visual hierarchy to draw more focus.",
                'severity' => 'medium',
            ];
        }

        return $insights;
    }

    /**
     * Compute average scroll depth from the scroll heatmap grid.
     *
     * @param  array<int, float>  $grid
     * @return array{title: string, description: string, severity: string}
     */
    private function scrollDepthInsight(array $grid, int $gridSize): array
    {
        // Sum each row to get vertical intensity profile
        $rowSums = [];
        for ($row = 0; $row < $gridSize; $row++) {
            $sum = 0.0;
            for ($col = 0; $col < $gridSize; $col++) {
                $sum += $grid[$row * $gridSize + $col];
            }
            $rowSums[] = $sum;
        }

        $totalIntensity = array_sum($rowSums);

        if ($totalIntensity <= 0) {
            return [
                'title' => 'No scroll data',
                'description' => 'No scroll events recorded.',
                'severity' => 'info',
            ];
        }

        // Weighted average row (0 = top, gridSize-1 = bottom)
        $weightedSum = 0.0;
        foreach ($rowSums as $row => $intensity) {
            $weightedSum += $row * $intensity;
        }
        $avgRow = $weightedSum / $totalIntensity;
        $avgDepthPercent = (int) round(($avgRow / ($gridSize - 1)) * 100);

        // Find the row where scroll drops below 10% of the max row
        $maxRow = max($rowSums);
        $dropoffRow = $gridSize;
        for ($row = 0; $row < $gridSize; $row++) {
            if ($rowSums[$row] < $maxRow * 0.1) {
                $dropoffRow = $row;
                break;
            }
        }
        $dropoffPercent = (int) round(($dropoffRow / $gridSize) * 100);

        $severity = $avgDepthPercent < 40 ? 'high' : ($avgDepthPercent < 60 ? 'medium' : 'info');

        return [
            'title' => "Average scroll depth: {$avgDepthPercent}%",
            'description' => "Testers scrolled to an average depth of {$avgDepthPercent}%. Scroll activity drops off significantly at {$dropoffPercent}% of the page. Content below this point is seen by very few users.",
            'severity' => $severity,
        ];
    }

    /**
     * @return array{title: string, description: string, severity: string}
     */
    private function concentrationInsight(float $gini, string $type): array
    {
        if ($gini > 0.7) {
            return [
                'title' => 'Highly concentrated attention',
                'description' => 'User attention is focused on very specific areas. This may indicate strong visual hierarchy, but also that large portions of the asset are being ignored.',
                'severity' => 'high',
            ];
        }

        if ($gini > 0.4) {
            return [
                'title' => 'Moderately focused attention',
                'description' => 'Users explore the asset but with clear focal points. This suggests a reasonable visual hierarchy with some areas of interest.',
                'severity' => 'medium',
            ];
        }

        return [
            'title' => 'Scattered attention pattern',
            'description' => 'User attention is spread broadly across the asset. Consider strengthening visual hierarchy to guide users toward key content.',
            'severity' => 'low',
        ];
    }
}
