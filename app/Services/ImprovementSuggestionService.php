<?php

namespace App\Services;

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\HeatmapData;
use Illuminate\Support\Str;

class ImprovementSuggestionService
{
    private const GRID_SIZE = 50;

    /**
     * Generate prioritized improvement suggestions for an asset.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generate(Asset $asset): array
    {
        $analysis = $asset->latestAnalysis;

        if (! $analysis || ! $analysis->isComplete()) {
            return [];
        }

        if (! $asset->hasGoal()) {
            return [];
        }

        $attentionProblems = $this->analyzeAttentionProblems($asset);
        $feedbackSuggestions = $this->extractFromFeedback($analysis);
        $goalMetrics = $this->extractGoalMetrics($asset, $analysis);

        $merged = $this->mergeSuggestions($attentionProblems, $feedbackSuggestions, $goalMetrics);

        return $this->prioritize($merged);
    }

    /**
     * Generate suggestions and cache them on the analysis record.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generateAndCache(Asset $asset, Analysis $analysis): array
    {
        $suggestions = $this->generate($asset);

        $analysis->update(['improvement_suggestions' => $suggestions]);

        return $suggestions;
    }

    /**
     * Analyze attention problems from heatmap data.
     *
     * @return array<int, array<string, mixed>>
     */
    public function analyzeAttentionProblems(Asset $asset): array
    {
        $problems = [];
        $goalCells = $asset->goalGridCells(self::GRID_SIZE);

        if (empty($goalCells)) {
            return [];
        }

        // Get heatmap data from latest test
        $latestTest = $asset->tests()
            ->whereHas('completedSessions')
            ->latest()
            ->first();

        if (! $latestTest) {
            return [];
        }

        $heatmaps = HeatmapData::where('test_id', $latestTest->id)->get();

        foreach ($heatmaps as $heatmap) {
            $grid = $heatmap->data_points ?? [];

            if (empty($grid)) {
                continue;
            }

            $total = array_sum($grid);

            if ($total <= 0) {
                continue;
            }

            // Calculate goal region activity
            $goalTotal = 0.0;
            foreach ($goalCells as $idx) {
                $goalTotal += $grid[$idx] ?? 0;
            }
            $goalPercent = round(($goalTotal / $total) * 100, 1);

            // Find competing elements
            $competing = $this->findCompetingElements($grid, $goalCells, self::GRID_SIZE);

            // Low goal attention
            if ($goalPercent < 15 && in_array($heatmap->type, ['eye_gaze', 'fixation', 'click'])) {
                $typeLabel = ucfirst(str_replace('_', ' ', $heatmap->type));
                $problems[] = [
                    'id' => 'low_goal_attention_'.$heatmap->type,
                    'priority' => $goalPercent < 8 ? 'critical' : 'high',
                    'title' => "Low goal region {$typeLabel} activity",
                    'problem' => "The goal region receives only {$goalPercent}% of {$typeLabel} activity, well below the 15% threshold for effective goal placement.",
                    'suggestion' => 'Increase the visual prominence of the goal element — use larger size, higher contrast colors, or add directional cues (arrows, whitespace) pointing to it.',
                    'data_points' => [
                        'goal_activity_percent' => $goalPercent,
                        'heatmap_type' => $heatmap->type,
                    ],
                    'affected_region' => $this->goalRegionBounds($asset),
                    'generation_prompt_hint' => "Make the CTA/goal area more visually prominent with higher contrast and larger size. Current goal area gets only {$goalPercent}% of attention.",
                ];
            }

            // Competing elements stealing attention
            if (! empty($competing)) {
                $topCompeting = $competing[0];
                $competingPercent = round(($topCompeting['intensity'] / $total) * 100, 1);

                $problems[] = [
                    'id' => 'competing_elements_'.$heatmap->type,
                    'priority' => count($competing) >= 3 ? 'critical' : 'high',
                    'title' => 'Competing elements distract from goal',
                    'problem' => count($competing).' hotspot(s) outside the goal region compete for attention. The strongest competing area receives '.$competingPercent.'% of activity.',
                    'suggestion' => 'Reduce visual weight of competing elements — desaturate non-goal imagery, reduce header size, or remove decorative elements near competing hotspots.',
                    'data_points' => [
                        'competing_count' => count($competing),
                        'strongest_competing_percent' => $competingPercent,
                        'heatmap_type' => $heatmap->type,
                    ],
                    'affected_region' => [
                        'x' => $topCompeting['x'],
                        'y' => $topCompeting['y'],
                        'width' => 0.1,
                        'height' => 0.1,
                    ],
                    'generation_prompt_hint' => 'Reduce visual prominence of non-goal elements that are stealing attention. Simplify the design to guide eyes toward the CTA.',
                ];
            }
        }

        return $problems;
    }

    /**
     * Find hotspots outside the goal region that exceed 2x average intensity.
     *
     * @param  array<int, float>  $grid
     * @param  array<int>  $goalCells
     * @return array<int, array{x: float, y: float, intensity: float}>
     */
    public function findCompetingElements(array $grid, array $goalCells, int $gridSize): array
    {
        $total = array_sum($grid);
        $avg = $total / max(count($grid), 1);
        $threshold = $avg * 2;
        $goalCellSet = array_flip($goalCells);
        $competing = [];

        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                $idx = $y * $gridSize + $x;
                $val = $grid[$idx] ?? 0;

                if ($val >= $threshold && ! isset($goalCellSet[$idx])) {
                    $competing[] = [
                        'x' => round($x / $gridSize, 2),
                        'y' => round($y / $gridSize, 2),
                        'intensity' => $val,
                    ];
                }
            }
        }

        usort($competing, fn ($a, $b) => $b['intensity'] <=> $a['intensity']);

        return array_slice($competing, 0, 5);
    }

    /**
     * Extract improvement suggestions from AI feedback items.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractFromFeedback(Analysis $analysis): array
    {
        $analysis->loadMissing('feedbackItems');
        $suggestions = [];

        foreach ($analysis->feedbackItems as $item) {
            if (! $item->recommendation) {
                continue;
            }

            $priority = match ($item->severity) {
                'critical' => 'critical',
                'warning' => 'high',
                default => 'medium',
            };

            $suggestions[] = [
                'id' => 'feedback_'.$item->id,
                'priority' => $priority,
                'title' => $item->title,
                'problem' => $item->description,
                'suggestion' => $item->recommendation,
                'data_points' => [
                    'category' => $item->category,
                    'severity' => $item->severity,
                    'score_impact' => $item->score_impact,
                ],
                'affected_region' => null,
                'generation_prompt_hint' => $item->recommendation,
            ];
        }

        return $suggestions;
    }

    /**
     * Extract suggestions from goal metrics and effectiveness analysis.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractGoalMetrics(Asset $asset, Analysis $analysis): array
    {
        $suggestions = [];
        $goalEffectiveness = $analysis->results['goal_effectiveness'] ?? null;

        if (! $goalEffectiveness) {
            return [];
        }

        // Convert weaknesses into suggestions
        $weaknesses = $goalEffectiveness['weaknesses'] ?? [];
        $recommendations = $goalEffectiveness['recommendations'] ?? [];

        foreach ($weaknesses as $i => $weakness) {
            $recommendation = $recommendations[$i] ?? 'Address this weakness to improve goal effectiveness.';

            $suggestions[] = [
                'id' => 'goal_weakness_'.$i,
                'priority' => 'high',
                'title' => Str::limit($weakness, 60),
                'problem' => $weakness,
                'suggestion' => $recommendation,
                'data_points' => [
                    'goal_score' => $analysis->goal_score,
                    'goal_type' => $asset->goal_type,
                ],
                'affected_region' => $this->goalRegionBounds($asset),
                'generation_prompt_hint' => $recommendation,
            ];
        }

        return $suggestions;
    }

    /**
     * Merge suggestions from all sources, deduplicating by similarity.
     *
     * @return array<int, array<string, mixed>>
     */
    public function mergeSuggestions(array $attentionProblems, array $feedbackSuggestions, array $goalMetrics): array
    {
        $all = array_merge($attentionProblems, $goalMetrics, $feedbackSuggestions);
        $seen = [];
        $deduplicated = [];

        foreach ($all as $suggestion) {
            $key = Str::slug($suggestion['title']);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $deduplicated[] = $suggestion;
        }

        return $deduplicated;
    }

    /**
     * Rank by priority and limit to 3-7 suggestions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function prioritize(array $suggestions): array
    {
        $priorityOrder = ['critical' => 0, 'high' => 1, 'medium' => 2];

        usort($suggestions, function ($a, $b) use ($priorityOrder) {
            $pa = $priorityOrder[$a['priority']] ?? 3;
            $pb = $priorityOrder[$b['priority']] ?? 3;

            return $pa <=> $pb;
        });

        return array_slice($suggestions, 0, 7);
    }

    /**
     * Get bounding box of the first goal region for affected_region output.
     *
     * @return array{x: float, y: float, width: float, height: float}|null
     */
    private function goalRegionBounds(Asset $asset): ?array
    {
        $regions = $asset->goal_regions ?? [];

        if (empty($regions)) {
            return null;
        }

        return [
            'x' => $regions[0]['x'] ?? 0,
            'y' => $regions[0]['y'] ?? 0,
            'width' => $regions[0]['width'] ?? 0,
            'height' => $regions[0]['height'] ?? 0,
        ];
    }
}
