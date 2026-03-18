<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import GazeCursor from './GazeCursor.vue';
import {
    PlayIcon,
    PauseIcon,
    ForwardIcon,
    BackwardIcon,
} from '@heroicons/vue/24/solid';

const props = defineProps({
    assetUrl: { type: String, required: true },
    timeline: { type: Array, required: true },
    fixations: { type: Array, default: () => [] },
    duration: { type: Number, required: true },
    showGaze: { type: Boolean, default: true },
    showMouse: { type: Boolean, default: true },
    showFixations: { type: Boolean, default: true },
});

const playing = ref(false);
const currentTime = ref(0);
const speed = ref(1);
const animFrame = ref(null);
const lastFrameTime = ref(null);

const speeds = [0.5, 1, 2, 4];

// Find the current event index via binary search
const findEventIndex = (time) => {
    let lo = 0;
    let hi = props.timeline.length - 1;
    while (lo <= hi) {
        const mid = (lo + hi) >> 1;
        if (props.timeline[mid].t <= time) {
            lo = mid + 1;
        } else {
            hi = mid - 1;
        }
    }
    return hi;
};

// Current gaze position
const currentGaze = computed(() => {
    if (!props.showGaze) return null;
    const idx = findEventIndex(currentTime.value);
    for (let i = idx; i >= Math.max(0, idx - 20); i--) {
        const evt = props.timeline[i];
        if (evt.type === 'gaze') return evt;
    }
    return null;
});

// Current mouse position
const currentMouse = computed(() => {
    if (!props.showMouse) return null;
    const idx = findEventIndex(currentTime.value);
    for (let i = idx; i >= Math.max(0, idx - 50); i--) {
        const evt = props.timeline[i];
        if (evt.type === 'move' || evt.type === 'click') return evt;
    }
    return null;
});

// Recent clicks (within last 500ms)
const recentClicks = computed(() => {
    const t = currentTime.value;
    const idx = findEventIndex(t);
    const clicks = [];
    for (let i = idx; i >= Math.max(0, idx - 100); i--) {
        const evt = props.timeline[i];
        if (evt.t < t - 500) break;
        if (evt.type === 'click') {
            clicks.push(evt);
        }
    }
    return clicks;
});

// Active fixation at current time
const activeFixation = computed(() => {
    if (!props.showFixations) return null;
    return props.fixations.find(f => currentTime.value >= f.start && currentTime.value <= f.end);
});

// All fixations up to current time (for scanpath)
const visibleFixations = computed(() => {
    if (!props.showFixations) return [];
    return props.fixations.filter(f => f.start <= currentTime.value);
});

// Progress percentage
const progress = computed(() => {
    if (!props.duration) return 0;
    return (currentTime.value / props.duration) * 100;
});

// Formatted time display
const formatTime = (ms) => {
    const totalSec = Math.floor(ms / 1000);
    const min = Math.floor(totalSec / 60);
    const sec = totalSec % 60;
    return `${min}:${String(sec).padStart(2, '0')}`;
};

// Animation loop
const tick = (timestamp) => {
    if (!playing.value) return;

    if (lastFrameTime.value !== null) {
        const deltaMs = (timestamp - lastFrameTime.value) * speed.value;
        currentTime.value = Math.min(currentTime.value + deltaMs, props.duration);

        if (currentTime.value >= props.duration) {
            playing.value = false;
            currentTime.value = props.duration;
            lastFrameTime.value = null;
            return;
        }
    }

    lastFrameTime.value = timestamp;
    animFrame.value = requestAnimationFrame(tick);
};

const play = () => {
    if (currentTime.value >= props.duration) {
        currentTime.value = 0;
    }
    playing.value = true;
    lastFrameTime.value = null;
    animFrame.value = requestAnimationFrame(tick);
};

const pause = () => {
    playing.value = false;
    lastFrameTime.value = null;
    if (animFrame.value) {
        cancelAnimationFrame(animFrame.value);
    }
};

const togglePlay = () => {
    playing.value ? pause() : play();
};

const seek = (event) => {
    const rect = event.currentTarget.getBoundingClientRect();
    const pct = (event.clientX - rect.left) / rect.width;
    currentTime.value = Math.max(0, Math.min(props.duration, pct * props.duration));
};

const skipForward = () => {
    currentTime.value = Math.min(props.duration, currentTime.value + 5000);
};

const skipBackward = () => {
    currentTime.value = Math.max(0, currentTime.value - 5000);
};

const cycleSpeed = () => {
    const idx = speeds.indexOf(speed.value);
    speed.value = speeds[(idx + 1) % speeds.length];
};

watch(playing, (val) => {
    if (!val && animFrame.value) {
        cancelAnimationFrame(animFrame.value);
    }
});

onUnmounted(() => {
    if (animFrame.value) {
        cancelAnimationFrame(animFrame.value);
    }
});
</script>

<template>
    <div class="flex flex-col">
        <!-- Asset viewport with cursor overlays -->
        <div class="relative bg-gray-900 rounded-t-lg overflow-hidden">
            <img
                :src="assetUrl"
                alt="Asset"
                class="w-full h-auto block"
                draggable="false"
            />

            <!-- Fixation scanpath SVG -->
            <svg
                v-if="showFixations && visibleFixations.length > 1"
                class="absolute inset-0 w-full h-full pointer-events-none z-10"
                preserveAspectRatio="none"
                viewBox="0 0 100 100"
            >
                <!-- Saccade lines -->
                <line
                    v-for="(f, i) in visibleFixations.slice(1)"
                    :key="'line-' + i"
                    :x1="visibleFixations[i].x * 100"
                    :y1="visibleFixations[i].y * 100"
                    :x2="f.x * 100"
                    :y2="f.y * 100"
                    stroke="rgba(168, 85, 247, 0.4)"
                    stroke-width="0.15"
                    stroke-dasharray="0.3,0.2"
                />
                <!-- Fixation circles -->
                <circle
                    v-for="f in visibleFixations"
                    :key="'fix-' + f.seq"
                    :cx="f.x * 100"
                    :cy="f.y * 100"
                    :r="Math.max(0.4, Math.min(1.5, f.duration / 500))"
                    fill="rgba(168, 85, 247, 0.25)"
                    stroke="rgba(168, 85, 247, 0.6)"
                    stroke-width="0.08"
                />
                <!-- Fixation sequence numbers -->
                <text
                    v-for="f in visibleFixations"
                    :key="'txt-' + f.seq"
                    :x="f.x * 100"
                    :y="f.y * 100"
                    text-anchor="middle"
                    dominant-baseline="central"
                    fill="rgba(168, 85, 247, 0.9)"
                    font-size="0.6"
                    font-weight="bold"
                >
                    {{ f.seq + 1 }}
                </text>
            </svg>

            <!-- Active fixation highlight -->
            <div
                v-if="activeFixation"
                class="absolute rounded-full border-2 border-purple-400 bg-purple-400/20 pointer-events-none z-15 animate-pulse"
                :style="{
                    left: `${activeFixation.x * 100}%`,
                    top: `${activeFixation.y * 100}%`,
                    width: `${Math.max(24, Math.min(48, activeFixation.duration / 10))}px`,
                    height: `${Math.max(24, Math.min(48, activeFixation.duration / 10))}px`,
                    transform: 'translate(-50%, -50%)',
                }"
            />

            <!-- Gaze cursor -->
            <GazeCursor
                v-if="currentGaze"
                :x="currentGaze.x"
                :y="currentGaze.y"
                :confidence="currentGaze.confidence"
                type="gaze"
                :visible="showGaze"
            />

            <!-- Mouse cursor -->
            <GazeCursor
                v-if="currentMouse"
                :x="currentMouse.x"
                :y="currentMouse.y"
                :type="currentMouse.type === 'click' ? 'click' : 'move'"
                :visible="showMouse"
            />

            <!-- Click ripples -->
            <div
                v-for="(click, i) in recentClicks"
                :key="'click-' + i + '-' + click.t"
                class="absolute rounded-full bg-red-500/30 border border-red-500/60 pointer-events-none z-20 animate-ping"
                :style="{
                    left: `${click.x * 100}%`,
                    top: `${click.y * 100}%`,
                    width: '20px',
                    height: '20px',
                    transform: 'translate(-50%, -50%)',
                }"
            />
        </div>

        <!-- Controls bar -->
        <div class="bg-gray-800 rounded-b-lg px-4 py-3 space-y-2">
            <!-- Timeline scrubber -->
            <div
                class="relative h-2 bg-gray-600 rounded-full cursor-pointer group"
                @click="seek"
            >
                <div
                    class="absolute inset-y-0 left-0 bg-indigo-500 rounded-full transition-all duration-75"
                    :style="{ width: `${progress}%` }"
                />
                <!-- Fixation markers on timeline -->
                <div
                    v-for="f in fixations"
                    :key="'marker-' + f.seq"
                    class="absolute top-0 h-full bg-purple-400/50 rounded"
                    :style="{
                        left: `${(f.start / duration) * 100}%`,
                        width: `${Math.max(0.2, ((f.end - f.start) / duration) * 100)}%`,
                    }"
                />
                <!-- Playhead -->
                <div
                    class="absolute top-1/2 -translate-y-1/2 w-3.5 h-3.5 bg-white rounded-full shadow-md opacity-0 group-hover:opacity-100 transition-opacity"
                    :style="{ left: `${progress}%`, transform: 'translate(-50%, -50%)' }"
                />
            </div>

            <!-- Buttons row -->
            <div class="flex items-center gap-3">
                <button @click="skipBackward" class="text-gray-400 hover:text-white transition-colors">
                    <BackwardIcon class="h-5 w-5" />
                </button>

                <button @click="togglePlay" class="text-white hover:text-indigo-300 transition-colors">
                    <PauseIcon v-if="playing" class="h-7 w-7" />
                    <PlayIcon v-else class="h-7 w-7" />
                </button>

                <button @click="skipForward" class="text-gray-400 hover:text-white transition-colors">
                    <ForwardIcon class="h-5 w-5" />
                </button>

                <!-- Time display -->
                <span class="text-sm text-gray-300 font-mono tabular-nums">
                    {{ formatTime(currentTime) }} / {{ formatTime(duration) }}
                </span>

                <!-- Speed button -->
                <button
                    @click="cycleSpeed"
                    class="ml-auto px-2.5 py-1 text-xs font-semibold rounded bg-gray-700 text-gray-300 hover:bg-gray-600 hover:text-white transition-colors"
                >
                    {{ speed }}x
                </button>
            </div>
        </div>
    </div>
</template>
