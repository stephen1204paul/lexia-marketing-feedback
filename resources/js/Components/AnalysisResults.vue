<script setup>
import { ref, computed } from 'vue';
import {
    CheckCircleIcon,
    ExclamationTriangleIcon,
    LightBulbIcon,
    ArrowPathIcon,
} from '@heroicons/vue/24/outline';
import { getScoreColor, getScoreRingColor, parseModelLabel } from '@/Composables/useFormatters';

const props = defineProps({
    analysis: Object,
    assetStatus: String,
    availableModels: {
        type: Object,
        default: () => ({}),
    },
});

defineEmits(['reanalyze']);

const modelLabel = computed(() => parseModelLabel(props.analysis?.model, props.availableModels));

const activeCategory = ref('all');

const categories = [
    { key: 'all', label: 'All' },
    { key: 'technical', label: 'Technical' },
    { key: 'behavioral', label: 'Behavioral' },
    { key: 'psychology', label: 'Psychology' },
    { key: 'cultural', label: 'Cultural' },
];

const filteredItems = computed(() => {
    const items = props.analysis?.feedback_items ?? [];
    if (activeCategory.value === 'all') {
        return items;
    }
    return items.filter(item => item.category === activeCategory.value);
});

const scoreColor = computed(() => getScoreColor(props.analysis?.overall_score));
const scoreRingColor = computed(() => getScoreRingColor(props.analysis?.overall_score));

const severityConfig = {
    critical: { class: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200', icon: ExclamationTriangleIcon },
    warning: { class: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200', icon: ExclamationTriangleIcon },
    suggestion: { class: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200', icon: LightBulbIcon },
};

const categoryCount = computed(() => {
    const items = props.analysis?.feedback_items ?? [];
    const counts = { all: items.length };
    for (const cat of ['technical', 'behavioral', 'psychology', 'cultural']) {
        counts[cat] = items.filter(i => i.category === cat).length;
    }
    return counts;
});
</script>

<template>
    <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg p-6">
        <!-- Processing state -->
        <div v-if="assetStatus === 'processing'" class="flex flex-col items-center justify-center py-12">
            <ArrowPathIcon class="h-10 w-10 text-indigo-500 animate-spin" />
            <p class="mt-4 text-sm font-medium text-gray-600 dark:text-gray-300">Analyzing your asset...</p>
            <p class="mt-1 text-xs text-gray-400">This usually takes 15-30 seconds.</p>
        </div>

        <!-- Failed state -->
        <div v-else-if="assetStatus === 'failed' && !analysis" class="flex flex-col items-center justify-center py-12">
            <ExclamationTriangleIcon class="h-10 w-10 text-red-500" />
            <p class="mt-4 text-sm font-medium text-red-600 dark:text-red-400">Analysis failed</p>
            <button
                @click="$emit('reanalyze')"
                class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700"
            >
                <ArrowPathIcon class="h-4 w-4" />
                Retry Analysis
            </button>
        </div>

        <!-- Complete state -->
        <div v-else-if="analysis && analysis.status === 'complete'">
            <!-- Header with score -->
            <div class="flex items-start justify-between mb-6">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">AI Analysis Results</h3>
                        <span v-if="modelLabel" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            {{ modelLabel }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ analysis.results?.summary }}
                    </p>
                </div>
                <div class="flex items-center gap-4">
                    <button
                        @click="$emit('reanalyze')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600"
                    >
                        <ArrowPathIcon class="h-3.5 w-3.5" />
                        Re-analyze
                    </button>
                    <!-- Score circle -->
                    <div class="relative flex items-center justify-center w-16 h-16">
                        <svg class="w-16 h-16 -rotate-90" viewBox="0 0 36 36">
                            <circle
                                cx="18" cy="18" r="15.9"
                                fill="none"
                                class="stroke-gray-200 dark:stroke-gray-700"
                                stroke-width="3"
                            />
                            <circle
                                cx="18" cy="18" r="15.9"
                                fill="none"
                                :class="scoreRingColor"
                                stroke-width="3"
                                stroke-linecap="round"
                                :stroke-dasharray="`${(analysis.overall_score ?? 0)} 100`"
                            />
                        </svg>
                        <span :class="['absolute text-sm font-bold', scoreColor]">
                            {{ analysis.overall_score ?? '—' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Category tabs -->
            <div class="flex gap-1 border-b border-gray-200 dark:border-gray-700 mb-4">
                <button
                    v-for="cat in categories"
                    :key="cat.key"
                    @click="activeCategory = cat.key"
                    :class="[
                        'px-3 py-2 text-sm font-medium border-b-2 -mb-px transition-colors',
                        activeCategory === cat.key
                            ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400'
                            : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'
                    ]"
                >
                    {{ cat.label }}
                    <span
                        v-if="categoryCount[cat.key]"
                        class="ml-1 text-xs text-gray-400"
                    >({{ categoryCount[cat.key] }})</span>
                </button>
            </div>

            <!-- Feedback items -->
            <div class="space-y-3">
                <div
                    v-for="item in filteredItems"
                    :key="item.id"
                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-4"
                >
                    <div class="flex items-start gap-3">
                        <component
                            :is="severityConfig[item.severity]?.icon ?? LightBulbIcon"
                            class="h-5 w-5 mt-0.5 flex-shrink-0"
                            :class="{
                                'text-red-500': item.severity === 'critical',
                                'text-yellow-500': item.severity === 'warning',
                                'text-blue-500': item.severity === 'suggestion',
                            }"
                        />
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <h4 class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ item.title }}</h4>
                                <span
                                    :class="['inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium', severityConfig[item.severity]?.class]"
                                >
                                    {{ item.severity }}
                                </span>
                                <span class="text-xs text-gray-400 capitalize">{{ item.category }}</span>
                            </div>
                            <p class="text-sm text-gray-600 dark:text-gray-300">{{ item.description }}</p>
                            <div v-if="item.recommendation" class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                <span class="font-medium text-gray-700 dark:text-gray-200">Recommendation:</span>
                                {{ item.recommendation }}
                            </div>
                        </div>
                        <div v-if="item.score_impact" class="flex-shrink-0 text-xs font-medium text-gray-400">
                            +{{ item.score_impact }}pts
                        </div>
                    </div>
                </div>
                <p v-if="filteredItems.length === 0" class="text-sm text-gray-500 text-center py-4">
                    No items in this category.
                </p>
            </div>
        </div>

        <!-- No analysis yet -->
        <div v-else class="text-center py-8">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-2">Analysis</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Click "Start AI Analysis" to get feedback on this asset.
            </p>
        </div>
    </div>
</template>
