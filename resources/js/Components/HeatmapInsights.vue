<script setup>
import { InformationCircleIcon, ExclamationTriangleIcon, LightBulbIcon } from '@heroicons/vue/24/outline';

defineProps({
    insights: {
        type: Array,
        default: () => [],
    },
});

const severityIcon = (severity) => {
    switch (severity) {
        case 'high': return ExclamationTriangleIcon;
        case 'medium': return LightBulbIcon;
        default: return InformationCircleIcon;
    }
};

const severityColor = (severity) => {
    switch (severity) {
        case 'high': return 'text-red-500 bg-red-50 dark:bg-red-900/20';
        case 'medium': return 'text-yellow-500 bg-yellow-50 dark:bg-yellow-900/20';
        default: return 'text-blue-500 bg-blue-50 dark:bg-blue-900/20';
    }
};
</script>

<template>
    <div v-if="insights.length" class="space-y-3">
        <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Insights</h4>
        <div
            v-for="(insight, index) in insights"
            :key="index"
            class="rounded-lg p-3 flex items-start gap-3"
            :class="severityColor(insight.severity)"
        >
            <component
                :is="severityIcon(insight.severity)"
                class="h-5 w-5 flex-shrink-0 mt-0.5"
            />
            <div class="min-w-0">
                <p class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ insight.title }}</p>
                <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">{{ insight.description }}</p>
            </div>
        </div>
    </div>
</template>
