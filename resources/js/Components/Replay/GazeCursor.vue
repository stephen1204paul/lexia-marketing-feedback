<script setup>
import { computed } from 'vue';

const props = defineProps({
    x: { type: Number, default: 0 },
    y: { type: Number, default: 0 },
    type: { type: String, default: 'gaze' },
    visible: { type: Boolean, default: true },
    confidence: { type: Number, default: 1 },
});

const style = computed(() => ({
    left: `${props.x * 100}%`,
    top: `${props.y * 100}%`,
    opacity: props.visible ? Math.max(0.3, props.confidence) : 0,
    transform: 'translate(-50%, -50%)',
}));

const cursorClass = computed(() => {
    if (props.type === 'click') return 'bg-red-500 ring-4 ring-red-300/50 w-5 h-5';
    if (props.type === 'gaze') return 'bg-emerald-400 border-2 border-emerald-600 w-6 h-6';
    return 'bg-blue-500 w-3 h-3';
});
</script>

<template>
    <div
        class="absolute rounded-full pointer-events-none transition-all duration-75 z-20"
        :class="cursorClass"
        :style="style"
    />
</template>
