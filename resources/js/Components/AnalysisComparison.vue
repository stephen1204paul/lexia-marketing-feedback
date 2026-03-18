<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    HandThumbUpIcon,
    HandThumbDownIcon,
    ArrowPathIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    ClockIcon,
} from '@heroicons/vue/24/outline';
import { HandThumbUpIcon as HandThumbUpSolid, HandThumbDownIcon as HandThumbDownSolid } from '@heroicons/vue/24/solid';
import { getScoreColor, getScoreRingColor, parseModelLabel, parseProviderLabel } from '@/Composables/useFormatters';

const props = defineProps({
    analyses: Array,
    availableModels: Object,
});

const completedAnalyses = computed(() =>
    props.analyses.filter(a => a.status === 'complete')
);

const processingAnalyses = computed(() =>
    props.analyses.filter(a => a.status === 'processing' || a.status === 'queued')
);

const failedAnalyses = computed(() =>
    props.analyses.filter(a => a.status === 'failed')
);

const modelLabel = (modelKey) => {
    if (!modelKey) return 'Default';
    return parseModelLabel(modelKey, props.availableModels) ?? 'Default';
};

const providerLabel = (modelKey) => parseProviderLabel(modelKey, props.availableModels);
const scoreColor = getScoreColor;
const scoreRingColor = getScoreRingColor;

const severityCounts = (analysis) => {
    const items = analysis.feedback_items ?? [];
    return {
        critical: items.filter(i => i.severity === 'critical').length,
        warning: items.filter(i => i.severity === 'warning').length,
        suggestion: items.filter(i => i.severity === 'suggestion').length,
    };
};

const bestScore = computed(() => {
    const scores = completedAnalyses.value
        .map(a => a.overall_score)
        .filter(s => s != null);
    return scores.length ? Math.max(...scores) : null;
});

const rateAnalysis = (analysis, rating) => {
    router.put(route('analyses.rating.update', analysis.id), {
        rating,
        rating_notes: null,
    }, {
        preserveScroll: true,
    });
};

const expandedAnalysis = ref(null);

const toggleExpand = (id) => {
    expandedAnalysis.value = expandedAnalysis.value === id ? null : id;
};
</script>

<template>
    <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Model Comparison</h3>

        <!-- Processing indicator -->
        <div v-if="processingAnalyses.length" class="mb-4 flex items-center gap-2 text-sm text-indigo-600 dark:text-indigo-400">
            <ArrowPathIcon class="h-4 w-4 animate-spin" />
            {{ processingAnalyses.length }} analysis{{ processingAnalyses.length > 1 ? 'es' : '' }} in progress...
        </div>

        <!-- Failed indicator -->
        <div v-if="failedAnalyses.length" class="mb-4">
            <div v-for="a in failedAnalyses" :key="a.id" class="flex items-center gap-2 text-sm text-red-500">
                <ExclamationTriangleIcon class="h-4 w-4" />
                {{ modelLabel(a.model) }} failed: {{ a.results?.error ?? 'Unknown error' }}
            </div>
        </div>

        <!-- Comparison grid -->
        <div v-if="completedAnalyses.length" class="grid gap-4" :class="{
            'grid-cols-1': completedAnalyses.length === 1,
            'grid-cols-2': completedAnalyses.length === 2,
            'grid-cols-3': completedAnalyses.length >= 3,
        }">
            <div
                v-for="analysis in completedAnalyses"
                :key="analysis.id"
                class="border rounded-lg p-4 transition-colors"
                :class="analysis.overall_score === bestScore && completedAnalyses.length > 1
                    ? 'border-green-300 dark:border-green-700 bg-green-50/50 dark:bg-green-900/10'
                    : 'border-gray-200 dark:border-gray-700'"
            >
                <!-- Model header -->
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-100">
                            {{ modelLabel(analysis.model) }}
                        </p>
                        <p class="text-xs text-gray-400">{{ providerLabel(analysis.model) }}</p>
                    </div>
                    <div v-if="analysis.overall_score === bestScore && completedAnalyses.length > 1" class="flex items-center gap-1 text-xs text-green-600 dark:text-green-400">
                        <CheckCircleIcon class="h-3.5 w-3.5" />
                        Best
                    </div>
                </div>

                <!-- Score ring -->
                <div class="flex items-center gap-3 mb-3">
                    <div class="relative flex items-center justify-center w-14 h-14">
                        <svg class="w-14 h-14 -rotate-90" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="15.9" fill="none" class="stroke-gray-200 dark:stroke-gray-700" stroke-width="3" />
                            <circle cx="18" cy="18" r="15.9" fill="none" :class="scoreRingColor(analysis.overall_score)" stroke-width="3" stroke-linecap="round" :stroke-dasharray="`${analysis.overall_score ?? 0} 100`" />
                        </svg>
                        <span :class="['absolute text-sm font-bold', scoreColor(analysis.overall_score)]">
                            {{ analysis.overall_score ?? '—' }}
                        </span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 space-y-0.5">
                        <div class="flex items-center gap-1">
                            <ClockIcon class="h-3 w-3" />
                            {{ ((analysis.processing_time_ms ?? 0) / 1000).toFixed(1) }}s
                        </div>
                        <div>{{ (analysis.feedback_items ?? []).length }} items</div>
                    </div>
                </div>

                <!-- Severity breakdown -->
                <div class="flex gap-2 mb-3">
                    <span v-if="severityCounts(analysis).critical" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                        {{ severityCounts(analysis).critical }} critical
                    </span>
                    <span v-if="severityCounts(analysis).warning" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                        {{ severityCounts(analysis).warning }} warning
                    </span>
                    <span v-if="severityCounts(analysis).suggestion" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                        {{ severityCounts(analysis).suggestion }} suggestion
                    </span>
                </div>

                <!-- Summary -->
                <p class="text-xs text-gray-600 dark:text-gray-300 mb-3 line-clamp-2">
                    {{ analysis.results?.summary }}
                </p>

                <!-- Expand / collapse items -->
                <button
                    @click="toggleExpand(analysis.id)"
                    class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline mb-2"
                >
                    {{ expandedAnalysis === analysis.id ? 'Hide details' : 'Show details' }}
                </button>

                <div v-if="expandedAnalysis === analysis.id" class="space-y-2 mb-3 max-h-64 overflow-y-auto">
                    <div
                        v-for="item in analysis.feedback_items"
                        :key="item.id"
                        class="text-xs border-l-2 pl-2"
                        :class="{
                            'border-red-400': item.severity === 'critical',
                            'border-yellow-400': item.severity === 'warning',
                            'border-blue-400': item.severity === 'suggestion',
                        }"
                    >
                        <p class="font-medium text-gray-700 dark:text-gray-200">{{ item.title }}</p>
                        <p class="text-gray-500 dark:text-gray-400">{{ item.recommendation }}</p>
                    </div>
                </div>

                <!-- Rating -->
                <div class="flex items-center gap-2 pt-3 border-t border-gray-200 dark:border-gray-700">
                    <span class="text-xs text-gray-400">Rate:</span>
                    <button
                        @click="rateAnalysis(analysis, 1)"
                        class="p-1 rounded hover:bg-green-50 dark:hover:bg-green-900/20"
                        :class="analysis.rating === 1 ? 'text-green-500' : 'text-gray-400'"
                    >
                        <component :is="analysis.rating === 1 ? HandThumbUpSolid : HandThumbUpIcon" class="h-4 w-4" />
                    </button>
                    <button
                        @click="rateAnalysis(analysis, -1)"
                        class="p-1 rounded hover:bg-red-50 dark:hover:bg-red-900/20"
                        :class="analysis.rating === -1 ? 'text-red-500' : 'text-gray-400'"
                    >
                        <component :is="analysis.rating === -1 ? HandThumbDownSolid : HandThumbDownIcon" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        <p v-else-if="!processingAnalyses.length" class="text-sm text-gray-500 text-center py-4">
            No analyses to compare yet. Run an evaluation to get started.
        </p>
    </div>
</template>
