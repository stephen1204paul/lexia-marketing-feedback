<script setup>
import { ref, computed, onMounted } from 'vue';

const props = defineProps({
    heatmapData: {
        type: Object,
        required: true,
    },
    assetUrl: {
        type: String,
        default: null,
    },
});

const imageLoaded = ref(false);
const imageRef = ref(null);
const gridSize = 50;

// Collapse 50x50 grid into 50 rows by summing columns
const rowIntensities = computed(() => {
    const data = props.heatmapData?.data_points || [];
    if (data.length === 0) return [];

    const rows = [];
    for (let row = 0; row < gridSize; row++) {
        let sum = 0;
        for (let col = 0; col < gridSize; col++) {
            sum += data[row * gridSize + col] || 0;
        }
        rows.push(sum);
    }
    return rows;
});

const maxIntensity = computed(() => Math.max(...rowIntensities.value, 1));

// Compute average scroll depth
const avgScrollDepth = computed(() => {
    const rows = rowIntensities.value;
    const total = rows.reduce((a, b) => a + b, 0);
    if (total <= 0) return 0;

    let weighted = 0;
    rows.forEach((intensity, row) => {
        weighted += row * intensity;
    });

    return Math.round((weighted / total / (gridSize - 1)) * 100);
});

// Find dropoff point (where intensity drops below 10% of max)
const dropoffPercent = computed(() => {
    const rows = rowIntensities.value;
    const max = maxIntensity.value;

    for (let row = 0; row < gridSize; row++) {
        if (rows[row] < max * 0.1) {
            return Math.round((row / gridSize) * 100);
        }
    }
    return 100;
});

// Generate row colors based on intensity
const rowColor = (intensity) => {
    const ratio = intensity / maxIntensity.value;
    if (ratio > 0.7) return 'bg-green-500';
    if (ratio > 0.4) return 'bg-yellow-500';
    if (ratio > 0.1) return 'bg-orange-500';
    if (ratio > 0) return 'bg-red-500';
    return 'bg-gray-200 dark:bg-gray-700';
};

const rowOpacity = (intensity) => {
    const ratio = intensity / maxIntensity.value;
    return Math.max(0.1, ratio);
};

const depthLabels = [
    { percent: 0, label: 'Top' },
    { percent: 25, label: '25%' },
    { percent: 50, label: '50%' },
    { percent: 75, label: '75%' },
    { percent: 100, label: 'Bottom' },
];
</script>

<template>
    <div class="space-y-4">
        <!-- Stats row -->
        <div class="grid grid-cols-3 gap-4">
            <div class="text-center">
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ avgScrollDepth }}%</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Avg Scroll Depth</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ dropoffPercent }}%</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Dropoff Point</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ heatmapData?.session_count || 0 }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Sessions</p>
            </div>
        </div>

        <!-- Visualization -->
        <div class="flex gap-4">
            <!-- Asset preview (left) -->
            <div class="flex-1 relative">
                <img
                    v-if="assetUrl"
                    ref="imageRef"
                    :src="assetUrl"
                    @load="imageLoaded = true"
                    alt="Asset"
                    class="w-full rounded-md"
                />
                <!-- Loading skeleton -->
                <div v-else-if="!imageLoaded && assetUrl" class="bg-gray-100 dark:bg-gray-700 rounded-md h-64 animate-pulse" />
                <div v-else class="bg-gray-100 dark:bg-gray-700 rounded-md h-64 flex items-center justify-center">
                    <p class="text-gray-500 text-sm">No preview</p>
                </div>

                <!-- Fold line -->
                <div
                    class="absolute left-0 right-0 border-t-2 border-dashed border-blue-500 pointer-events-none"
                    :style="{ top: '40%' }"
                >
                    <span class="absolute -top-5 right-2 text-xs bg-blue-500 text-white px-1.5 py-0.5 rounded">
                        Fold
                    </span>
                </div>
            </div>

            <!-- Scroll depth bar (right) -->
            <div class="w-16 flex flex-col relative">
                <!-- Depth labels -->
                <div
                    v-for="label in depthLabels"
                    :key="label.percent"
                    class="absolute right-full mr-2 text-xs text-gray-400 whitespace-nowrap"
                    :style="{ top: label.percent + '%', transform: 'translateY(-50%)' }"
                >
                    {{ label.label }}
                </div>

                <!-- Gradient bar -->
                <div class="flex-1 flex flex-col rounded-md overflow-hidden border border-gray-200 dark:border-gray-700">
                    <div
                        v-for="(intensity, row) in rowIntensities"
                        :key="row"
                        :class="rowColor(intensity)"
                        :style="{ opacity: rowOpacity(intensity), flex: '1 1 0' }"
                    />
                </div>

                <!-- Dropoff indicator -->
                <div
                    v-if="dropoffPercent < 100"
                    class="absolute left-0 right-0 border-t-2 border-red-500 pointer-events-none"
                    :style="{ top: dropoffPercent + '%' }"
                >
                    <span class="absolute left-full ml-1 -top-3 text-xs text-red-500 whitespace-nowrap">
                        {{ dropoffPercent }}%
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
