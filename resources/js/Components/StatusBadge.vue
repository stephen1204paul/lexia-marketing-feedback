<script setup>
import { getStatusColor } from '@/Composables/useFormatters';

defineProps({
    status: {
        type: String,
        required: true,
    },
    size: {
        type: String,
        default: 'sm',
        validator: (v) => ['sm', 'md'].includes(v),
    },
});
</script>

<template>
    <span
        :class="[
            getStatusColor(status),
            size === 'sm' ? 'px-1.5 py-0.5 text-xs' : 'px-2.5 py-0.5 text-xs',
            'inline-flex items-center rounded-full font-medium',
        ]"
    >
        {{ status }}
    </span>
</template>
