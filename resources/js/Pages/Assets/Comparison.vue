<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import HeatmapViewer from '@/Components/Heatmap/HeatmapViewer.vue';
import {
    ArrowLeftIcon,
    SparklesIcon,
    UsersIcon,
    EyeIcon,
    CursorArrowRaysIcon,
    ExclamationTriangleIcon,
    LightBulbIcon,
    XCircleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    asset: Object,
    assetUrl: String,
    aiAnalysis: Object,
    heatmaps: Object,
    realDataStats: Object,
});

const selectedHeatmapType = ref(
    props.heatmaps?.fixation ? 'fixation'
    : props.heatmaps?.eye_gaze ? 'eye_gaze'
    : props.heatmaps?.click ? 'click'
    : 'mouse_move'
);

const heatmapTypes = [
    { value: 'eye_gaze', label: 'Eye Gaze', icon: EyeIcon },
    { value: 'fixation', label: 'Fixations', icon: EyeIcon },
    { value: 'click', label: 'Clicks', icon: CursorArrowRaysIcon },
    { value: 'mouse_move', label: 'Mouse', icon: CursorArrowRaysIcon },
];

const availableHeatmapTypes = computed(() =>
    heatmapTypes.filter(t => props.heatmaps?.[t.value])
);

const selectedHeatmapData = computed(() =>
    props.heatmaps?.[selectedHeatmapType.value] || null
);

const hasRealData = computed(() => Object.keys(props.heatmaps || {}).length > 0);
const hasAiData = computed(() => props.aiAnalysis?.status === 'complete');
const hasBothSides = computed(() => hasRealData.value && hasAiData.value);

// AI feedback grouped by category
const feedbackByCategory = computed(() => {
    if (!props.aiAnalysis?.feedback_items) return {};
    const groups = {};
    for (const item of props.aiAnalysis.feedback_items) {
        if (!groups[item.category]) groups[item.category] = [];
        groups[item.category].push(item);
    }
    return groups;
});

const categoryLabels = {
    technical: 'Technical',
    behavioral: 'Behavioral',
    psychology: 'Psychology',
    cultural: 'Cultural',
};

const categoryColors = {
    technical: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    behavioral: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    psychology: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
    cultural: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
};

const severityIcons = {
    critical: XCircleIcon,
    warning: ExclamationTriangleIcon,
    suggestion: LightBulbIcon,
};

const severityColors = {
    critical: 'text-red-500',
    warning: 'text-yellow-500',
    suggestion: 'text-blue-500',
};

const getScoreColor = (score) => {
    if (score >= 70) return 'text-green-600';
    if (score >= 40) return 'text-yellow-600';
    return 'text-red-600';
};

const getScoreRingColor = (score) => {
    if (score >= 70) return 'stroke-green-500';
    if (score >= 40) return 'stroke-yellow-500';
    return 'stroke-red-500';
};

const formatDuration = (ms) => {
    if (!ms) return '—';
    const sec = Math.round(ms / 1000);
    return sec < 60 ? `${sec}s` : `${Math.floor(sec / 60)}m ${sec % 60}s`;
};
</script>

<template>
    <AppLayout :title="`AI vs Real — ${asset.name || 'Asset'}`">
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('assets.show', asset.id)"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                >
                    <ArrowLeftIcon class="h-5 w-5" />
                </Link>
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                        AI vs Real Comparison
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ asset.name || 'Untitled Asset' }}
                    </p>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Missing data warnings -->
                <div v-if="!hasBothSides" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <ExclamationTriangleIcon class="h-5 w-5 text-yellow-500 mt-0.5 flex-shrink-0" />
                        <div class="text-sm text-yellow-800 dark:text-yellow-300">
                            <p v-if="!hasAiData && !hasRealData">
                                No data available yet. Run an AI analysis and collect tester sessions to enable comparison.
                            </p>
                            <p v-else-if="!hasAiData">
                                No AI analysis available. <Link :href="route('assets.show', asset.id)" class="font-medium underline">Run an analysis</Link> to compare with real user data.
                            </p>
                            <p v-else>
                                No real user heatmap data yet. Create a test and generate heatmaps after collecting sessions.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Summary cards -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- AI Analysis Summary -->
                    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                        <div class="flex items-center gap-2 mb-4">
                            <SparklesIcon class="h-5 w-5 text-indigo-500" />
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">AI Prediction</h3>
                        </div>

                        <div v-if="hasAiData" class="space-y-4">
                            <div class="flex items-center gap-6">
                                <!-- Score ring -->
                                <div class="relative w-20 h-20 flex-shrink-0">
                                    <svg class="w-20 h-20 -rotate-90" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.5" fill="none" stroke-width="3" class="stroke-gray-200 dark:stroke-gray-700" />
                                        <circle
                                            cx="18" cy="18" r="15.5" fill="none" stroke-width="3"
                                            stroke-linecap="round"
                                            :class="getScoreRingColor(aiAnalysis.overall_score)"
                                            :stroke-dasharray="`${(aiAnalysis.overall_score / 100) * 97.4} 97.4`"
                                        />
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="text-lg font-bold" :class="getScoreColor(aiAnalysis.overall_score)">
                                            {{ aiAnalysis.overall_score }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ aiAnalysis.results?.summary || 'No summary available.' }}
                                    </p>
                                    <p class="mt-2 text-xs text-gray-400">
                                        Model: {{ aiAnalysis.model }} &middot;
                                        {{ aiAnalysis.feedback_items?.length || 0 }} findings
                                    </p>
                                </div>
                            </div>

                            <!-- Category breakdown -->
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="(items, category) in feedbackByCategory"
                                    :key="category"
                                    :class="categoryColors[category]"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                                >
                                    {{ categoryLabels[category] || category }}: {{ items.length }}
                                </span>
                            </div>
                        </div>

                        <div v-else class="text-center py-8 text-gray-400 dark:text-gray-500">
                            <SparklesIcon class="h-10 w-10 mx-auto mb-2 opacity-50" />
                            <p class="text-sm">No AI analysis yet</p>
                        </div>
                    </div>

                    <!-- Real User Data Summary -->
                    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                        <div class="flex items-center gap-2 mb-4">
                            <UsersIcon class="h-5 w-5 text-green-500" />
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Real User Data</h3>
                        </div>

                        <div v-if="hasRealData" class="space-y-4">
                            <div class="grid grid-cols-3 gap-4">
                                <div>
                                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ realDataStats.total_sessions }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Sessions</p>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ formatDuration(realDataStats.avg_duration_ms) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Avg Duration</p>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold" :class="realDataStats.avg_calibration >= 0.7 ? 'text-green-600' : 'text-yellow-600'">
                                        {{ Math.round(realDataStats.avg_calibration * 100) }}%
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Calibration</p>
                                </div>
                            </div>

                            <!-- Available heatmap types -->
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="type in availableHeatmapTypes"
                                    :key="type.value"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300"
                                >
                                    {{ type.label }} data available
                                </span>
                            </div>
                        </div>

                        <div v-else class="text-center py-8 text-gray-400 dark:text-gray-500">
                            <UsersIcon class="h-10 w-10 mx-auto mb-2 opacity-50" />
                            <p class="text-sm">No real user data yet</p>
                        </div>
                    </div>
                </div>

                <!-- Side-by-side view -->
                <div v-if="hasBothSides" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Left: Real User Heatmap -->
                    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                        <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <UsersIcon class="h-4 w-4 text-green-500" />
                                    <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Where Users Actually Looked</h4>
                                </div>
                            </div>
                            <!-- Heatmap type selector -->
                            <div class="flex gap-1.5 mt-2">
                                <button
                                    v-for="type in availableHeatmapTypes"
                                    :key="type.value"
                                    @click="selectedHeatmapType = type.value"
                                    :class="[
                                        'px-2.5 py-1 rounded text-xs font-medium transition-colors',
                                        selectedHeatmapType === type.value
                                            ? 'bg-green-600 text-white'
                                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'
                                    ]"
                                >
                                    {{ type.label }}
                                </button>
                            </div>
                        </div>
                        <div class="p-3">
                            <HeatmapViewer
                                v-if="selectedHeatmapData"
                                :assetUrl="assetUrl"
                                :heatmapData="selectedHeatmapData"
                                :type="selectedHeatmapType"
                            />
                        </div>
                        <div class="px-5 py-2 bg-gray-50 dark:bg-gray-900/50 text-xs text-gray-500">
                            {{ selectedHeatmapData?.session_count }} session(s) &middot;
                            {{ selectedHeatmapData?.metadata?.total_events?.toLocaleString() || '—' }} events
                        </div>
                    </div>

                    <!-- Right: AI Feedback Items -->
                    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                        <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center gap-2">
                                <SparklesIcon class="h-4 w-4 text-indigo-500" />
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">What AI Predicted</h4>
                            </div>
                        </div>
                        <div class="divide-y divide-gray-100 dark:divide-gray-700 max-h-[600px] overflow-y-auto">
                            <template v-for="(items, category) in feedbackByCategory" :key="category">
                                <!-- Category header -->
                                <div class="px-5 py-2 bg-gray-50 dark:bg-gray-900/50 sticky top-0 z-10">
                                    <span :class="categoryColors[category]" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold">
                                        {{ categoryLabels[category] || category }}
                                    </span>
                                </div>
                                <!-- Items -->
                                <div v-for="item in items" :key="item.id" class="px-5 py-3">
                                    <div class="flex items-start gap-2">
                                        <component
                                            :is="severityIcons[item.severity]"
                                            :class="severityColors[item.severity]"
                                            class="h-4 w-4 mt-0.5 flex-shrink-0"
                                        />
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {{ item.title }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">
                                                {{ item.description }}
                                            </p>
                                            <p class="mt-1 text-xs text-indigo-600 dark:text-indigo-400">
                                                {{ item.recommendation }}
                                            </p>
                                        </div>
                                        <span v-if="item.score_impact" class="text-xs font-mono text-gray-400 flex-shrink-0">
                                            -{{ item.score_impact }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Single-side view when only one data source exists -->
                <div v-else-if="hasRealData" class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <UsersIcon class="h-4 w-4 text-green-500" />
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Real User Heatmap</h4>
                            </div>
                            <div class="flex gap-1.5">
                                <button
                                    v-for="type in availableHeatmapTypes"
                                    :key="type.value"
                                    @click="selectedHeatmapType = type.value"
                                    :class="[
                                        'px-2.5 py-1 rounded text-xs font-medium transition-colors',
                                        selectedHeatmapType === type.value
                                            ? 'bg-green-600 text-white'
                                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'
                                    ]"
                                >
                                    {{ type.label }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="p-4">
                        <HeatmapViewer
                            v-if="selectedHeatmapData"
                            :assetUrl="assetUrl"
                            :heatmapData="selectedHeatmapData"
                            :type="selectedHeatmapType"
                        />
                    </div>
                </div>

                <div v-else-if="hasAiData" class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2">
                            <SparklesIcon class="h-4 w-4 text-indigo-500" />
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">AI Feedback</h4>
                        </div>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        <template v-for="(items, category) in feedbackByCategory" :key="category">
                            <div class="px-5 py-2 bg-gray-50 dark:bg-gray-900/50">
                                <span :class="categoryColors[category]" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold">
                                    {{ categoryLabels[category] || category }}
                                </span>
                            </div>
                            <div v-for="item in items" :key="item.id" class="px-5 py-3">
                                <div class="flex items-start gap-2">
                                    <component
                                        :is="severityIcons[item.severity]"
                                        :class="severityColors[item.severity]"
                                        class="h-4 w-4 mt-0.5 flex-shrink-0"
                                    />
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ item.title }}</p>
                                        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ item.description }}</p>
                                        <p class="mt-1 text-xs text-indigo-600 dark:text-indigo-400">{{ item.recommendation }}</p>
                                    </div>
                                    <span v-if="item.score_impact" class="text-xs font-mono text-gray-400 flex-shrink-0">
                                        -{{ item.score_impact }}
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
