<script setup>
import { ref, shallowRef, computed, onMounted, watch, markRaw } from 'vue';
import h337 from 'heatmap.js';

const props = defineProps({
    assetUrl: String,
    heatmapData: Object,
    type: {
        type: String,
        default: 'mouse_move',
        validator: (value) => ['mouse_move', 'click', 'eye_gaze', 'fixation'].includes(value),
    },
    // Optional ordered scanpath to overlay; array of { x:0-1, y:0-1, seq_index, duration_ms }
    scanpath: {
        type: Array,
        default: () => [],
    },
    // Optional goal regions overlay; array of { x:0-1, y:0-1, width:0-1, height:0-1, label }
    goalRegions: {
        type: Array,
        default: () => [],
    },
});

const containerRef = ref(null);
const imageRef = ref(null);
const overlayRef = ref(null);
const mountRef = ref(null);
// Use shallowRef to prevent Vue from making heatmap internals reactive
// This fixes Safari's "Attempted to assign to readonly property" error
const heatmapInstance = shallowRef(null);
const imageLoaded = ref(false);
const dimensions = ref({ width: 0, height: 0 });

// Map normalized scanpath to pixel coordinates
const scanpathPixels = computed(() => {
    if (!props.scanpath || !dimensions.value.width || !dimensions.value.height) return [];
    return props.scanpath.map((p) => ({
        x: Math.floor((p.x ?? 0) * dimensions.value.width),
        y: Math.floor((p.y ?? 0) * dimensions.value.height),
        seq: p.seq_index ?? 0,
        duration: p.duration_ms ?? 0,
    }));
});

// Map normalized goal regions to pixel coordinates
const goalRegionPixels = computed(() => {
    if (!props.goalRegions || !dimensions.value.width || !dimensions.value.height) return [];
    return props.goalRegions.map((r) => ({
        x: (r.x ?? 0) * dimensions.value.width,
        y: (r.y ?? 0) * dimensions.value.height,
        width: (r.width ?? 0) * dimensions.value.width,
        height: (r.height ?? 0) * dimensions.value.height,
        label: r.label || '',
    }));
});

const heatmapConfig = computed(() => {
    const configs = {
        mouse_move: {
            radius: 25,
            maxOpacity: 0.6,
            minOpacity: 0,
            blur: 0.75,
            gradient: {
                0.0: 'rgba(0, 0, 255, 0)',
                0.2: 'rgba(0, 255, 255, 0.3)',
                0.4: 'rgba(0, 255, 0, 0.5)',
                0.6: 'rgba(255, 255, 0, 0.7)',
                0.8: 'rgba(255, 128, 0, 0.8)',
                1.0: 'rgba(255, 0, 0, 1)',
            },
        },
        click: {
            radius: 40,
            maxOpacity: 0.8,
            minOpacity: 0,
            blur: 0.85,
            gradient: {
                0.0: 'rgba(255, 0, 0, 0)',
                0.5: 'rgba(255, 100, 0, 0.5)',
                1.0: 'rgba(255, 0, 0, 1)',
            },
        },
        eye_gaze: {
            radius: 30,
            maxOpacity: 0.5,
            minOpacity: 0,
            blur: 0.8,
            gradient: {
                0.0: 'rgba(0, 255, 0, 0)',
                0.3: 'rgba(100, 255, 100, 0.3)',
                0.6: 'rgba(255, 255, 0, 0.5)',
                1.0: 'rgba(255, 100, 0, 0.8)',
            },
        },
        fixation: {
            radius: 50,
            maxOpacity: 0.7,
            minOpacity: 0,
            blur: 0.9,
            gradient: {
                0.0: 'rgba(128, 0, 255, 0)',
                0.4: 'rgba(200, 0, 255, 0.4)',
                0.7: 'rgba(255, 0, 200, 0.6)',
                1.0: 'rgba(255, 0, 0, 0.9)',
            },
        },
    };

    return configs[props.type] || configs.mouse_move;
});

const initializeHeatmap = () => {
    if (!containerRef.value || !imageLoaded.value) return;

    // Clean up any existing heatmap canvas inside overlay
    if (mountRef.value) {
        while (mountRef.value.firstChild) mountRef.value.removeChild(mountRef.value.firstChild);
    }

    // Measure mount box inside the absolute overlay
    const mountEl = mountRef.value;
    const rect = mountEl.getBoundingClientRect();
    dimensions.value = {
        width: mountEl.clientWidth || rect.width,
        height: mountEl.clientHeight || rect.height,
    };

    // Initialize heatmap.js mounted to the inner mount element
    const instance = h337.create({
        container: mountEl,
        ...heatmapConfig.value,
    });
    heatmapInstance.value = markRaw(instance);

    renderHeatmap();
};

const renderHeatmap = () => {
    if (!heatmapInstance.value || !props.heatmapData) return;

    const data = [...(props.heatmapData.data_points || [])];

    // Convert grid data to points
    const points = [];
    const gridSize = Math.sqrt(data.length);
    const cellWidth = dimensions.value.width / gridSize;
    const cellHeight = dimensions.value.height / gridSize;

    data.forEach((value, index) => {
        if (value > 0) {
            const row = Math.floor(index / gridSize);
            const col = index % gridSize;

            points.push({
                x: Math.floor(col * cellWidth + cellWidth / 2),
                y: Math.floor(row * cellHeight + cellHeight / 2),
                value: value,
            });
        }
    });

    const maxValue = Math.max(...points.map(p => p.value), 1);

    // Deep clone the points to ensure heatmap.js can't mutate readonly props
    const clonedPoints = points.map(p => ({
        x: p.x,
        y: p.y,
        value: p.value
    }));

    heatmapInstance.value.setData({
        max: maxValue,
        data: clonedPoints,
    });
};

const handleImageLoad = () => {
    imageLoaded.value = true;
    initializeHeatmap();
};

// Reinitialize on data change
watch(() => props.heatmapData?.id, () => {
    if (imageLoaded.value) {
        initializeHeatmap();
    }
});

// Handle window resize
let resizeTimeout;
const handleResize = () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        if (imageLoaded.value) {
            initializeHeatmap();
        }
    }, 250);
};

onMounted(() => {
    window.addEventListener('resize', handleResize);

    // Keep dimensions synced with actual rendered size
    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => {
            if (imageLoaded.value) initializeHeatmap();
        });
        if (containerRef.value) ro.observe(containerRef.value);
    }
});
</script>

<template>
    <div ref="containerRef" class="relative inline-block w-full overflow-hidden">
        <img
            ref="imageRef"
            :src="assetUrl"
            @load="handleImageLoad"
            alt="Asset"
            class="w-full h-auto block"
        />
        <!-- Fixed overlay mount for heatmap -->
        <div ref="overlayRef" class="absolute inset-0 pointer-events-none z-10">
            <div ref="mountRef" class="relative w-full h-full"></div>
            <!-- SVG scanpath overlay -->
            <svg v-if="scanpathPixels.length" class="absolute inset-0 w-full h-full" :width="dimensions.width" :height="dimensions.height">
                <polyline
                    v-if="scanpathPixels.length > 1"
                    :points="scanpathPixels.map(p => `${p.x},${p.y}`).join(' ')"
                    fill="none"
                    stroke="rgba(59,130,246,0.8)"
                    stroke-width="2"
                />
                <g v-for="p in scanpathPixels" :key="p.seq">
                    <circle :cx="p.x" :cy="p.y" :r="Math.max(6, Math.sqrt(p.duration)/2)" fill="rgba(99,102,241,0.9)" />
                    <text :x="p.x" :y="p.y+4" text-anchor="middle" font-size="10" fill="#fff">{{ p.seq }}</text>
                </g>
            </svg>
            <!-- SVG goal region overlay -->
            <svg v-if="goalRegionPixels.length" class="absolute inset-0 w-full h-full" :width="dimensions.width" :height="dimensions.height">
                <g v-for="(r, i) in goalRegionPixels" :key="'goal-' + i">
                    <rect
                        :x="r.x" :y="r.y" :width="r.width" :height="r.height"
                        fill="rgba(59,130,246,0.1)"
                        stroke="rgba(59,130,246,0.8)"
                        stroke-width="2"
                        stroke-dasharray="6 3"
                    />
                    <text
                        v-if="r.label"
                        :x="r.x + 4" :y="r.y + 16"
                        fill="#fff"
                        font-size="12"
                        font-weight="600"
                        style="text-shadow: 0 1px 3px rgba(0,0,0,0.8)"
                    >{{ r.label }}</text>
                </g>
            </svg>
        </div>
        <div v-if="!imageLoaded" class="absolute inset-0 flex items-center justify-center bg-gray-100 z-0">
            <p class="text-gray-500">Loading heatmap...</p>
        </div>
    </div>
</template>
