<script setup>
import { computed } from 'vue';

const props = defineProps({
    scores: {
        type: Array,
        required: true,
    },
    width: {
        type: Number,
        default: 120,
    },
    height: {
        type: Number,
        default: 40,
    },
});

const points = computed(() => {
    if (props.scores.length < 2) return '';

    const padding = 2;
    const w = props.width - padding * 2;
    const h = props.height - padding * 2;
    const step = w / (props.scores.length - 1);

    return props.scores
        .map((score, i) => {
            const x = padding + i * step;
            const y = padding + h - (score / 100) * h;
            return `${x},${y}`;
        })
        .join(' ');
});

const trend = computed(() => {
    if (props.scores.length < 2) return 'neutral';
    const last = props.scores[props.scores.length - 1];
    const prev = props.scores[props.scores.length - 2];
    if (last > prev) return 'up';
    if (last < prev) return 'down';
    return 'neutral';
});

const strokeColor = computed(() => {
    return {
        up: '#22c55e',
        down: '#ef4444',
        neutral: '#6b7280',
    }[trend.value];
});

const latestScore = computed(() => props.scores[props.scores.length - 1] ?? null);
</script>

<template>
    <div v-if="scores.length >= 2" class="inline-flex items-center gap-2">
        <svg :width="width" :height="height" class="overflow-visible">
            <polyline
                :points="points"
                fill="none"
                :stroke="strokeColor"
                stroke-width="1.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>
        <span class="text-xs font-medium" :class="{
            'text-green-600': trend === 'up',
            'text-red-600': trend === 'down',
            'text-gray-500': trend === 'neutral',
        }">
            {{ latestScore }}
        </span>
    </div>
    <span v-else-if="scores.length === 1" class="text-sm font-medium text-gray-600">
        {{ scores[0] }}
    </span>
    <span v-else class="text-sm text-gray-400">—</span>
</template>
