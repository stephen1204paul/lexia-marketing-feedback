<script setup>
import { computed } from 'vue';
import { ChartBarSquareIcon, EyeSlashIcon, ArrowTrendingDownIcon, DocumentArrowDownIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    heatmaps: {
        type: Object,
        default: () => ({}),
    },
    insights: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['export-pdf']);

const gridSize = 50;

// Top 3 attention areas from eye_gaze or mouse_move grid
const topAttentionAreas = computed(() => {
    const heatmap = props.heatmaps?.eye_gaze || props.heatmaps?.mouse_move;
    if (!heatmap?.data_points) return [];

    const data = heatmap.data_points;
    const indexed = data.map((val, idx) => ({ val, idx }));
    indexed.sort((a, b) => b.val - a.val);

    const seen = new Set();
    const areas = [];

    for (const { val, idx } of indexed) {
        if (val <= 0 || areas.length >= 3) break;

        const row = Math.floor(idx / gridSize);
        const col = idx % gridSize;

        // Skip if too close to an existing area
        const key = `${Math.floor(row / 10)}-${Math.floor(col / 10)}`;
        if (seen.has(key)) continue;
        seen.add(key);

        const xPct = Math.round((col / gridSize) * 100);
        const yPct = Math.round((row / gridSize) * 100);

        const position = getPositionLabel(xPct, yPct);
        areas.push({ position, intensity: val, x: xPct, y: yPct });
    }

    return areas;
});

// Ignored regions (quadrants with <10% of total activity)
const ignoredRegions = computed(() => {
    const heatmap = props.heatmaps?.eye_gaze || props.heatmaps?.mouse_move;
    if (!heatmap?.data_points) return [];

    const data = heatmap.data_points;
    const total = data.reduce((a, b) => a + b, 0);
    if (total <= 0) return [];

    const half = Math.floor(gridSize / 2);
    const quadrants = {
        'Top-left': 0, 'Top-right': 0,
        'Bottom-left': 0, 'Bottom-right': 0,
    };

    for (let y = 0; y < gridSize; y++) {
        for (let x = 0; x < gridSize; x++) {
            const val = data[y * gridSize + x];
            const isTop = y < half;
            const isLeft = x < half;

            if (isTop && isLeft) quadrants['Top-left'] += val;
            else if (isTop) quadrants['Top-right'] += val;
            else if (isLeft) quadrants['Bottom-left'] += val;
            else quadrants['Bottom-right'] += val;
        }
    }

    const ignored = [];
    for (const [name, val] of Object.entries(quadrants)) {
        const pct = (val / total) * 100;
        if (pct < 10) {
            ignored.push({ name, percent: Math.round(pct) });
        }
    }

    return ignored;
});

// Average scroll depth
const avgScrollDepth = computed(() => {
    const heatmap = props.heatmaps?.scroll;
    if (!heatmap?.data_points) return null;

    const data = heatmap.data_points;
    const rowSums = [];
    for (let row = 0; row < gridSize; row++) {
        let sum = 0;
        for (let col = 0; col < gridSize; col++) {
            sum += data[row * gridSize + col] || 0;
        }
        rowSums.push(sum);
    }

    const total = rowSums.reduce((a, b) => a + b, 0);
    if (total <= 0) return 0;

    let weighted = 0;
    rowSums.forEach((intensity, row) => {
        weighted += row * intensity;
    });

    return Math.round((weighted / total / (gridSize - 1)) * 100);
});

const getPositionLabel = (x, y) => {
    const vLabel = y < 33 ? 'Top' : y < 66 ? 'Middle' : 'Bottom';
    const hLabel = x < 33 ? 'left' : x < 66 ? 'center' : 'right';
    return `${vLabel}-${hLabel}`;
};
</script>

<template>
    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Analytics Summary</h3>
            <button
                @click="emit('export-pdf')"
                class="inline-flex items-center gap-2 px-3 py-2 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700"
            >
                <DocumentArrowDownIcon class="h-4 w-4" />
                Export Report
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Top Attention Areas -->
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <ChartBarSquareIcon class="h-5 w-5 text-indigo-500" />
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Top Attention Areas</h4>
                </div>
                <div v-if="topAttentionAreas.length" class="space-y-2">
                    <div
                        v-for="(area, i) in topAttentionAreas"
                        :key="i"
                        class="flex items-center gap-2"
                    >
                        <span class="flex-shrink-0 w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 flex items-center justify-center text-xs font-bold">
                            {{ i + 1 }}
                        </span>
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ area.position }}</span>
                        <span class="text-xs text-gray-400">({{ area.x }}%, {{ area.y }}%)</span>
                    </div>
                </div>
                <p v-else class="text-sm text-gray-400">No data available</p>
            </div>

            <!-- Ignored Regions -->
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <EyeSlashIcon class="h-5 w-5 text-red-500" />
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Ignored Regions</h4>
                </div>
                <div v-if="ignoredRegions.length" class="space-y-2">
                    <div
                        v-for="region in ignoredRegions"
                        :key="region.name"
                        class="flex items-center gap-2"
                    >
                        <span class="w-2 h-2 rounded-full bg-red-400 flex-shrink-0" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ region.name }}</span>
                        <span class="text-xs text-gray-400">({{ region.percent }}%)</span>
                    </div>
                </div>
                <p v-else class="text-sm text-green-600 dark:text-green-400">All regions receive attention</p>
            </div>

            <!-- Scroll Depth -->
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <ArrowTrendingDownIcon class="h-5 w-5 text-teal-500" />
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Average Scroll Depth</h4>
                </div>
                <div v-if="avgScrollDepth !== null">
                    <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ avgScrollDepth }}%</p>
                    <p class="text-xs text-gray-500 mt-1">
                        <span v-if="avgScrollDepth < 40">Most testers don't scroll past the top third.</span>
                        <span v-else-if="avgScrollDepth < 60">Testers view roughly half the content.</span>
                        <span v-else>Good scroll engagement across the page.</span>
                    </p>
                </div>
                <p v-else class="text-sm text-gray-400">No scroll data</p>
            </div>
        </div>
    </div>
</template>
