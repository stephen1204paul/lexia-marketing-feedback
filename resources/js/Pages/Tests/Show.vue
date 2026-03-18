<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import HeatmapViewer from '@/Components/Heatmap/HeatmapViewer.vue';
import ScrollDepthViewer from '@/Components/Heatmap/ScrollDepthViewer.vue';
import HeatmapInsights from '@/Components/HeatmapInsights.vue';
import TestAnalyticsSummary from '@/Components/TestAnalyticsSummary.vue';
import GoalMetrics from '@/Components/GoalMetrics.vue';
import PdfViewer from '@/Components/PdfViewer.vue';
import { PlayIcon, PauseIcon, CheckCircleIcon, LinkIcon, ClipboardIcon, ChartBarIcon, FilmIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    test: Object,
    heatmaps: Object,
    scanpaths: Array,
    insights: {
        type: Object,
        default: () => ({}),
    },
    goalMetrics: {
        type: Object,
        default: null,
    },
});

const copied = ref(false);
const selectedHeatmapType = ref('mouse_move');

// Order filter for fixation ordinal grids
const orderFilter = ref('all'); // 'all' | '1'..'5'

// Computed to create a safe copy of the selected heatmap data (with optional ordinal filter)
const selectedHeatmapData = computed(() => {
    const base = props.heatmaps?.[selectedHeatmapType.value];
    if (!base) return null;

    // If fixation and an ordinal grid is available, replace data_points
    if (selectedHeatmapType.value === 'fixation' && orderFilter.value !== 'all') {
        const grids = base.metadata?.ordinal_grids || {};
        const k = String(orderFilter.value);
        const grid = grids[k] || grids[Number(k)] || null;
        if (Array.isArray(grid) && grid.length) {
            return { ...base, data_points: grid };
        }
    }

    return { ...base };
});
const generatingHeatmaps = ref(false);

// Scanpath overlay state
const showScanpath = ref(false);
const selectedSessionId = ref(null);
const availableScanpaths = computed(() => props.scanpaths || []);
// Default to first session if present
if (availableScanpaths.value.length > 0) {
    selectedSessionId.value = availableScanpaths.value[0].session_id;
}
const selectedScanpath = computed(() => {
    const sp = availableScanpaths.value.find(s => s.session_id === selectedSessionId.value);
    return sp ? sp.fixations : [];
});

const copyShareLink = () => {
    navigator.clipboard.writeText(props.test.share_url);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const activate = () => router.post(route('tests.activate', props.test.id));
const pause = () => router.post(route('tests.pause', props.test.id));
const complete = () => router.post(route('tests.complete', props.test.id));

const generateHeatmaps = () => {
    generatingHeatmaps.value = true;
    router.post(route('tests.heatmaps.generate', props.test.id), {}, {
        onFinish: () => generatingHeatmaps.value = false,
    });
};

const heatmapTypes = [
    { value: 'mouse_move', label: 'Mouse Movement', color: 'blue' },
    { value: 'click', label: 'Clicks', color: 'red' },
    { value: 'eye_gaze', label: 'Eye Gaze', color: 'green' },
    { value: 'fixation', label: 'Fixations', color: 'purple' },
    { value: 'scroll', label: 'Scroll Depth', color: 'teal' },
];

const exportReport = () => window.print();

const hasAnyHeatmap = Object.keys(props.heatmaps || {}).length > 0;
const hasCompletedSessions = (props.test.completed_sessions?.length || 0) > 0;
</script>

<template>
    <AppLayout :title="test.name">
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ test.name }}
                </h2>
                <div class="flex gap-2">
                    <button
                        v-if="test.status === 'draft' || test.status === 'paused'"
                        @click="activate"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-green-600 text-white rounded-md text-sm hover:bg-green-700"
                    >
                        <PlayIcon class="h-5 w-5" />
                        Activate
                    </button>
                    <button
                        v-if="test.status === 'active'"
                        @click="pause"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-yellow-600 text-white rounded-md text-sm hover:bg-yellow-700"
                    >
                        <PauseIcon class="h-5 w-5" />
                        Pause
                    </button>
                    <button
                        v-if="test.status !== 'completed'"
                        @click="complete"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700"
                    >
                        <CheckCircleIcon class="h-5 w-5" />
                        Complete
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Progress Card -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Progress</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Completed Sessions</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                                {{ test.completed_sessions?.length || 0 }} / {{ test.target_testers }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Progress</p>
                            <div class="flex items-center gap-3">
                                <div class="flex-1 bg-gray-200 rounded-full h-3 dark:bg-gray-700">
                                    <div
                                        class="bg-indigo-600 h-3 rounded-full transition-all"
                                        :style="{ width: test.progress_percentage + '%' }"
                                    ></div>
                                </div>
                                <span class="text-sm font-medium">{{ test.progress_percentage }}%</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100 capitalize">
                                {{ test.status }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Share Link Card -->
                <div v-if="test.status !== 'draft'" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Share Test Link</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                        Share this link with testers to collect feedback:
                    </p>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            :value="test.share_url"
                            readonly
                            class="flex-1 rounded-md border-gray-300 bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                        />
                        <button
                            @click="copyShareLink"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700"
                        >
                            <ClipboardIcon v-if="!copied" class="h-5 w-5" />
                            <CheckCircleIcon v-else class="h-5 w-5" />
                            {{ copied ? 'Copied!' : 'Copy' }}
                        </button>
                    </div>
                </div>

                <!-- Test Details -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Test Details</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Asset</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                                <Link :href="route('assets.show', test.asset.id)" class="text-indigo-600 hover:text-indigo-500">
                                    {{ test.asset.name || 'Untitled' }}
                                </Link>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Description</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">{{ test.description || 'No description' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Session Duration</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">{{ test.settings?.duration || 60 }} seconds</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Eye Tracking</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">
                                {{ test.settings?.eye_tracking_required ? 'Required' : 'Optional' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Created</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">{{ new Date(test.created_at).toLocaleString() }}</dd>
                        </div>
                        <div v-if="test.expires_at">
                            <dt class="text-gray-500 dark:text-gray-400">Expires</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">{{ new Date(test.expires_at).toLocaleString() }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Heatmap Analytics -->
                <div v-if="hasCompletedSessions" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <ChartBarIcon class="h-6 w-6 text-indigo-600" />
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Heatmap Analytics</h3>
                        </div>
                        <button
                            v-if="!hasAnyHeatmap"
                            @click="generateHeatmaps"
                            :disabled="generatingHeatmaps"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700 disabled:opacity-50"
                        >
                            <ChartBarIcon class="h-5 w-5" />
                            {{ generatingHeatmaps ? 'Generating...' : 'Generate Heatmaps' }}
                        </button>
                        <button
                            v-else
                            @click="generateHeatmaps"
                            :disabled="generatingHeatmaps"
                            class="inline-flex items-center gap-2 px-3 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded-md text-sm hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50"
                        >
                            {{ generatingHeatmaps ? 'Regenerating...' : 'Regenerate' }}
                        </button>
                    </div>

                    <div v-if="!hasAnyHeatmap" class="text-center py-12 text-gray-500 dark:text-gray-400">
                        <ChartBarIcon class="mx-auto h-12 w-12 mb-4 opacity-50" />
                        <p>No heatmaps generated yet.</p>
                        <p class="text-sm mt-2">Click "Generate Heatmaps" to analyze test data.</p>
                    </div>

                    <div v-else>
                        <!-- Heatmap Type Selector + Controls -->
                        <div class="flex gap-2 mb-6 flex-wrap items-center">
                            <button
                                v-for="type in heatmapTypes"
                                :key="type.value"
                                @click="selectedHeatmapType = type.value"
                                :class="[
                                    'px-4 py-2 rounded-md text-sm font-medium transition-colors',
                                    selectedHeatmapType === type.value
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600',
                                    !heatmaps[type.value] && 'opacity-50 cursor-not-allowed'
                                ]"
                                :disabled="!heatmaps[type.value]"
                            >
                                {{ type.label }}
                                <span v-if="heatmaps[type.value]" class="ml-2 text-xs opacity-75">
                                    ({{ heatmaps[type.value].session_count }} sessions)
                                </span>
                            </button>

                            <!-- Fixation order filter -->
                            <div v-if="selectedHeatmapType === 'fixation' && heatmaps.fixation?.metadata?.ordinal_grids" class="ml-2 flex items-center gap-2">
                                <label class="text-xs text-gray-600 dark:text-gray-300">Order</label>
                                <select v-model="orderFilter" class="text-sm rounded-md border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                                    <option value="all">All</option>
                                    <option v-for="k in 5" :key="k" :value="String(k)">{{ k }}</option>
                                </select>
                            </div>

                            <!-- Scanpath toggles -->
                            <div v-if="availableScanpaths.length" class="ml-auto flex items-center gap-2">
                                <label class="text-xs text-gray-600 dark:text-gray-300">Scanpath overlay</label>
                                <input type="checkbox" v-model="showScanpath" class="rounded" />
                                <select v-model.number="selectedSessionId" class="text-sm rounded-md border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                                    <option v-for="s in availableScanpaths" :key="s.session_id" :value="s.session_id">Session #{{ s.session_id }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- Heatmap Display -->
                        <div v-if="selectedHeatmapData" class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
                            <!-- Scroll depth gets its own viewer -->
                            <ScrollDepthViewer
                                v-if="selectedHeatmapType === 'scroll'"
                                :assetUrl="test.asset.url"
                                :heatmapData="selectedHeatmapData"
                            />
                            <template v-else>
                                <HeatmapViewer
                                    :assetUrl="test.asset.type === 'pdf' ? test.asset.thumbnail_url : test.asset.url"
                                    :heatmapData="selectedHeatmapData"
                                    :type="selectedHeatmapType"
                                    :scanpath="showScanpath ? selectedScanpath : []"
                                    :goalRegions="test.asset.goal_regions || []"
                                />
                            </template>
                            <div class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                                <p>
                                    Based on <strong>{{ heatmaps[selectedHeatmapType].session_count }}</strong> session(s)
                                    • Generated {{ new Date(heatmaps[selectedHeatmapType].generated_at).toLocaleString() }}
                                </p>
                            </div>

                            <!-- Insights for selected heatmap type -->
                            <HeatmapInsights
                                v-if="insights[selectedHeatmapType]"
                                :insights="insights[selectedHeatmapType]"
                                class="mt-4"
                            />
                        </div>
                        <div v-else class="text-center py-8 text-gray-500 dark:text-gray-400">
                            <p>No data available for this heatmap type.</p>
                        </div>
                    </div>
                </div>

                <!-- Analytics Summary -->
                <TestAnalyticsSummary
                    v-if="hasAnyHeatmap"
                    :heatmaps="heatmaps"
                    :insights="insights"
                    @export-pdf="exportReport"
                />

                <!-- Goal Metrics -->
                <GoalMetrics
                    v-if="goalMetrics && test.asset.goal_type"
                    :metrics="goalMetrics"
                    :goal-type="test.asset.goal_type"
                />

                <!-- Recent Sessions -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6" v-if="test.sessions?.length > 0 || hasCompletedSessions">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Recent Sessions</h3>
                    <div class="space-y-2">
                        <div v-for="session in test.sessions.slice(0, 5)" :key="session.id" class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">Session #{{ session.id }}</p>
                                <p class="text-xs text-gray-500">{{ new Date(session.created_at).toLocaleString() }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <Link
                                    v-if="session.status === 'completed'"
                                    :href="route('sessions.replay', session.id)"
                                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-indigo-600 hover:text-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 rounded transition-colors"
                                >
                                    <FilmIcon class="h-3.5 w-3.5" />
                                    Replay
                                </Link>
                                <span class="text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 capitalize">
                                    {{ session.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
