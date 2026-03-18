<script setup>
import { ref, computed, onMounted } from 'vue';
import { TrashIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    assetUrl: String,
    readonly: {
        type: Boolean,
        default: false,
    },
});

const regions = defineModel({ type: Array, default: () => [] });

const containerRef = ref(null);
const imageRef = ref(null);
const imageLoaded = ref(false);
const dimensions = ref({ width: 0, height: 0 });

// Drawing state
const isDrawing = ref(false);
const drawStart = ref(null);
const drawCurrent = ref(null);
const editingLabel = ref(null);

const MAX_REGIONS = 5;

const handleImageLoad = () => {
    imageLoaded.value = true;
    updateDimensions();
};

const updateDimensions = () => {
    if (!imageRef.value) return;
    const rect = imageRef.value.getBoundingClientRect();
    dimensions.value = { width: rect.width, height: rect.height };
};

onMounted(() => {
    window.addEventListener('resize', updateDimensions);
    if (typeof ResizeObserver !== 'undefined' && containerRef.value) {
        const ro = new ResizeObserver(updateDimensions);
        ro.observe(containerRef.value);
    }
});

// Convert normalized regions to pixel coordinates
const regionPixels = computed(() => {
    if (!dimensions.value.width || !dimensions.value.height) return [];
    return (regions.value || []).map((r, i) => ({
        index: i,
        x: r.x * dimensions.value.width,
        y: r.y * dimensions.value.height,
        width: r.width * dimensions.value.width,
        height: r.height * dimensions.value.height,
        label: r.label || '',
    }));
});

// Current draw preview in pixels
const drawPreview = computed(() => {
    if (!isDrawing.value || !drawStart.value || !drawCurrent.value) return null;
    const x = Math.min(drawStart.value.x, drawCurrent.value.x);
    const y = Math.min(drawStart.value.y, drawCurrent.value.y);
    const width = Math.abs(drawCurrent.value.x - drawStart.value.x);
    const height = Math.abs(drawCurrent.value.y - drawStart.value.y);
    return { x, y, width, height };
});

const getRelativePosition = (event) => {
    const rect = imageRef.value.getBoundingClientRect();
    return {
        x: event.clientX - rect.left,
        y: event.clientY - rect.top,
    };
};

const handleMouseDown = (event) => {
    if (props.readonly || (regions.value || []).length >= MAX_REGIONS) return;
    event.preventDefault();
    isDrawing.value = true;
    drawStart.value = getRelativePosition(event);
    drawCurrent.value = drawStart.value;
};

const handleMouseMove = (event) => {
    if (!isDrawing.value) return;
    drawCurrent.value = getRelativePosition(event);
};

const handleMouseUp = () => {
    if (!isDrawing.value || !drawStart.value || !drawCurrent.value) return;
    isDrawing.value = false;

    const minSize = 10; // minimum pixels
    const width = Math.abs(drawCurrent.value.x - drawStart.value.x);
    const height = Math.abs(drawCurrent.value.y - drawStart.value.y);

    if (width < minSize || height < minSize) {
        drawStart.value = null;
        drawCurrent.value = null;
        return;
    }

    // Convert to normalized coordinates
    const x = Math.min(drawStart.value.x, drawCurrent.value.x) / dimensions.value.width;
    const y = Math.min(drawStart.value.y, drawCurrent.value.y) / dimensions.value.height;
    const w = width / dimensions.value.width;
    const h = height / dimensions.value.height;

    const newRegion = {
        x: Math.max(0, Math.min(1, x)),
        y: Math.max(0, Math.min(1, y)),
        width: Math.min(w, 1 - x),
        height: Math.min(h, 1 - y),
        label: '',
    };

    regions.value = [...(regions.value || []), newRegion];
    editingLabel.value = (regions.value || []).length - 1;

    drawStart.value = null;
    drawCurrent.value = null;
};

const removeRegion = (index) => {
    const updated = [...(regions.value || [])];
    updated.splice(index, 1);
    regions.value = updated;
    if (editingLabel.value === index) {
        editingLabel.value = null;
    }
};

const updateLabel = (index, label) => {
    const updated = [...(regions.value || [])];
    updated[index] = { ...updated[index], label };
    regions.value = updated;
};
</script>

<template>
    <div ref="containerRef" class="space-y-3">
        <div class="relative inline-block w-full overflow-hidden select-none"
             @mousedown="handleMouseDown"
             @mousemove="handleMouseMove"
             @mouseup="handleMouseUp"
             @mouseleave="handleMouseUp"
        >
            <img
                ref="imageRef"
                :src="assetUrl"
                @load="handleImageLoad"
                alt="Asset"
                class="w-full h-auto block"
                :class="{ 'cursor-crosshair': !readonly && (regions || []).length < MAX_REGIONS }"
                draggable="false"
            />

            <!-- SVG overlay for regions -->
            <svg v-if="imageLoaded" class="absolute inset-0 w-full h-full pointer-events-none">
                <!-- Existing regions -->
                <g v-for="r in regionPixels" :key="r.index">
                    <rect
                        :x="r.x" :y="r.y" :width="r.width" :height="r.height"
                        fill="rgba(59,130,246,0.15)"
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
                    <!-- Delete button -->
                    <g v-if="!readonly" class="pointer-events-auto cursor-pointer" @click.stop="removeRegion(r.index)">
                        <circle :cx="r.x + r.width - 8" :cy="r.y + 8" r="10" fill="rgba(239,68,68,0.9)" />
                        <text :x="r.x + r.width - 8" :y="r.y + 12" text-anchor="middle" fill="#fff" font-size="14" font-weight="bold">&times;</text>
                    </g>
                </g>

                <!-- Draw preview -->
                <rect
                    v-if="drawPreview"
                    :x="drawPreview.x" :y="drawPreview.y" :width="drawPreview.width" :height="drawPreview.height"
                    fill="rgba(59,130,246,0.1)"
                    stroke="rgba(59,130,246,0.6)"
                    stroke-width="2"
                    stroke-dasharray="4 4"
                />
            </svg>
        </div>

        <!-- Region labels -->
        <div v-if="(regions || []).length > 0" class="space-y-2">
            <div v-for="(region, index) in (regions || [])" :key="index" class="flex items-center gap-2">
                <span class="text-xs text-gray-500 dark:text-gray-400 w-16 shrink-0">Region {{ index + 1 }}</span>
                <input
                    v-if="!readonly"
                    type="text"
                    :value="region.label"
                    @input="updateLabel(index, $event.target.value)"
                    placeholder="Label (e.g., Buy Now Button)"
                    class="flex-1 text-sm rounded-md border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                />
                <span v-else class="flex-1 text-sm text-gray-700 dark:text-gray-300">{{ region.label || 'Unlabeled' }}</span>
                <button
                    v-if="!readonly"
                    @click="removeRegion(index)"
                    class="p-1 text-red-500 hover:text-red-700"
                >
                    <TrashIcon class="h-4 w-4" />
                </button>
            </div>
        </div>

        <p v-if="!readonly" class="text-xs text-gray-500 dark:text-gray-400">
            <template v-if="(regions || []).length < MAX_REGIONS">
                Click and drag on the image to mark goal regions ({{ (regions || []).length }}/{{ MAX_REGIONS }}).
            </template>
            <template v-else>
                Maximum {{ MAX_REGIONS }} regions reached.
            </template>
        </p>
    </div>
</template>
