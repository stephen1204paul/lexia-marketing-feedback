<script setup>
import { Link, router, usePoll } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnalysisResults from '@/Components/AnalysisResults.vue';
import AnalysisComparison from '@/Components/AnalysisComparison.vue';
import EvalModelSelector from '@/Components/EvalModelSelector.vue';
import ScoreTrendChart from '@/Components/ScoreTrendChart.vue';
import ImprovementComparison from '@/Components/ImprovementComparison.vue';
import GoalMetrics from '@/Components/GoalMetrics.vue';
import ImprovementSuggestions from '@/Components/ImprovementSuggestions.vue';
import GeneratedImagePreview from '@/Components/GeneratedImagePreview.vue';
import PdfViewer from '@/Components/PdfViewer.vue';
import { EyeIcon, TrashIcon, PencilSquareIcon, PlayCircleIcon, BeakerIcon, ChevronDownIcon, ArrowsRightLeftIcon } from '@heroicons/vue/24/outline';
import { parseModelLabel } from '@/Composables/useFormatters';

const props = defineProps({
    asset: Object,
    availableModels: {
        type: Object,
        default: () => ({}),
    },
    teamModel: String,
    scoreHistory: {
        type: Array,
        default: () => [],
    },
    goalMetrics: {
        type: Object,
        default: null,
    },
    improvementSuggestions: {
        type: Array,
        default: () => [],
    },
    generatedImages: {
        type: Array,
        default: () => [],
    },
});

const isProcessing = computed(() =>
    props.asset.status === 'processing' ||
    (props.asset.analyses ?? []).some(a => a.status === 'processing' || a.status === 'queued') ||
    (props.generatedImages ?? []).some(g => g.status === 'processing' || g.status === 'queued')
);

const showGenerateModal = ref(false);

const { start, stop } = usePoll(3000, {
    only: ['asset', 'generatedImages'],
}, {
    autoStart: false,
});

watch(isProcessing, (processing) => {
    if (processing) {
        start();
    } else {
        stop();
    }
}, { immediate: true });

const showModelDropdown = ref(false);
const showEvalSelector = ref(false);

const selectedModel = ref(props.teamModel || Object.keys(props.availableModels)[0] || '');

const selectedModelLabel = computed(() => parseModelLabel(selectedModel.value, props.availableModels) ?? selectedModel.value);

const groupedModels = computed(() => {
    const groups = {};
    for (const [key, model] of Object.entries(props.availableModels)) {
        const provider = model.provider_label;
        if (!groups[provider]) {
            groups[provider] = [];
        }
        groups[provider].push({ key, ...model });
    }
    return groups;
});

const analyze = () => {
    showModelDropdown.value = false;
    router.post(route('assets.analyze', props.asset.id), {
        model: selectedModel.value,
    });
};

const hasMultipleAnalyses = computed(() =>
    (props.asset.analyses ?? []).filter(a => a.status === 'complete').length > 1
);
</script>

<template>
    <AppLayout :title="asset.name || 'Asset'">
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ asset.name || 'Asset' }}
                </h2>
                <div class="flex items-center gap-2">
                    <Link :href="route('assets.edit', asset.id)" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-md text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <PencilSquareIcon class="h-4 w-4" />
                        Edit
                    </Link>
                    <Link as="button" method="delete" :href="route('assets.destroy', asset.id)" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-red-600 border border-transparent rounded-md text-sm text-white hover:bg-red-700 transition-colors">
                        <TrashIcon class="h-4 w-4" />
                        Delete
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Preview -->
                        <div class="lg:col-span-2">
                            <div class="bg-gray-100 dark:bg-gray-700 rounded-md overflow-hidden">
                                <PdfViewer v-if="asset.type === 'pdf' && asset.url" :url="asset.url" :interactive="true" />
                                <img v-else-if="asset.url" :src="asset.url" :alt="asset.name" class="w-full" />
                                <div v-else class="p-12 text-center text-gray-500">No preview available</div>
                            </div>
                        </div>

                        <!-- Details -->
                        <div class="space-y-4">
                            <div>
                                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Details</h3>
                                <dl class="mt-2 text-sm text-gray-700 dark:text-gray-200 space-y-1">
                                    <div class="flex justify-between">
                                        <dt>Type</dt>
                                        <dd class="capitalize">{{ asset.type }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt>Status</dt>
                                        <dd class="capitalize">{{ asset.status }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt>Created</dt>
                                        <dd>{{ new Date(asset.created_at).toLocaleString() }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div v-if="scoreHistory.length >= 2" class="pt-4 border-t border-gray-200 dark:border-gray-700">
                                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Score History</h3>
                                <ScoreTrendChart :scores="scoreHistory" :width="200" :height="48" />
                            </div>

                            <div class="pt-4 border-t border-gray-200 dark:border-gray-700 space-y-3">
                                <!-- AI Analysis with model selector -->
                                <div>
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Analysis</h3>
                                            <p class="text-xs text-gray-500">Run AI analysis or compare models.</p>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <!-- Analyze button with model dropdown -->
                                            <div class="relative">
                                                <div class="flex">
                                                    <button
                                                        @click="analyze"
                                                        class="inline-flex items-center gap-2 px-3 py-2 bg-indigo-600 border border-transparent rounded-l-md text-sm text-white hover:bg-indigo-700 disabled:opacity-50"
                                                        :disabled="asset.status === 'processing'"
                                                    >
                                                        <PlayCircleIcon class="h-5 w-5" />
                                                        <span v-if="asset.status === 'processing'">Processing...</span>
                                                        <span v-else>Analyze</span>
                                                    </button>
                                                    <button
                                                        @click="showModelDropdown = !showModelDropdown"
                                                        class="inline-flex items-center px-2 py-2 bg-indigo-700 border-l border-indigo-500 rounded-r-md text-white hover:bg-indigo-800"
                                                        :disabled="asset.status === 'processing'"
                                                    >
                                                        <ChevronDownIcon class="h-4 w-4" />
                                                    </button>
                                                </div>

                                                <!-- Model dropdown -->
                                                <div
                                                    v-if="showModelDropdown"
                                                    class="absolute right-0 mt-1 w-56 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md shadow-lg z-10"
                                                >
                                                    <div class="py-1">
                                                        <template v-for="(models, provider) in groupedModels" :key="provider">
                                                            <p class="px-3 py-1 text-xs font-medium text-gray-400">{{ provider }}</p>
                                                            <button
                                                                v-for="model in models"
                                                                :key="model.key"
                                                                @click="selectedModel = model.key; showModelDropdown = false"
                                                                class="w-full text-left px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center justify-between"
                                                                :class="selectedModel === model.key ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300'"
                                                            >
                                                                {{ model.label }}
                                                                <span v-if="selectedModel === model.key" class="text-indigo-500">&#10003;</span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1">Model: {{ selectedModelLabel }}</p>

                                    <!-- Eval button -->
                                    <button
                                        @click="showEvalSelector = !showEvalSelector"
                                        class="mt-2 inline-flex items-center gap-1 text-xs text-indigo-600 dark:text-indigo-400 hover:underline"
                                    >
                                        <BeakerIcon class="h-3.5 w-3.5" />
                                        Compare multiple models
                                    </button>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">User Testing</h3>
                                        <p class="text-xs text-gray-500">Create a test to collect real user feedback.</p>
                                    </div>
                                    <Link
                                        :href="route('tests.create', { asset_id: asset.id })"
                                        class="inline-flex items-center gap-2 px-3 py-2 bg-green-600 border border-transparent rounded-md text-sm text-white hover:bg-green-700"
                                    >
                                        <EyeIcon class="h-5 w-5" />
                                        Create Test
                                    </Link>
                                </div>

                                <!-- AI vs Real comparison link -->
                                <div v-if="asset.latest_analysis || (asset.tests && asset.tests.length > 0)" class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Comparison</h3>
                                        <p class="text-xs text-gray-500">AI predictions vs real user data.</p>
                                    </div>
                                    <Link
                                        :href="route('assets.comparison', asset.id)"
                                        class="inline-flex items-center gap-2 px-3 py-2 bg-purple-600 border border-transparent rounded-md text-sm text-white hover:bg-purple-700"
                                    >
                                        <ArrowsRightLeftIcon class="h-5 w-5" />
                                        Compare
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Eval model selector (shown when toggled) -->
                <EvalModelSelector
                    v-if="showEvalSelector"
                    :asset-id="asset.id"
                    :available-models="availableModels"
                    @close="showEvalSelector = false"
                />

                <!-- Multi-model comparison (when there are multiple analyses) -->
                <AnalysisComparison
                    v-if="hasMultipleAnalyses || (asset.analyses ?? []).some(a => a.status === 'processing')"
                    :analyses="asset.analyses ?? []"
                    :available-models="availableModels"
                />

                <!-- Single analysis results (latest) -->
                <AnalysisResults
                    :analysis="asset.latest_analysis"
                    :asset-status="asset.status"
                    :available-models="availableModels"
                    @reanalyze="analyze"
                />

                <!-- Goal Metrics -->
                <GoalMetrics
                    v-if="goalMetrics && asset.goal_type"
                    :metrics="goalMetrics"
                    :goal-type="asset.goal_type"
                    :goal-effectiveness="asset.latest_analysis?.results?.goal_effectiveness"
                />

                <!-- Improvement Suggestions -->
                <ImprovementSuggestions
                    v-if="improvementSuggestions.length > 0"
                    :suggestions="improvementSuggestions"
                    :asset-id="asset.id"
                    :has-goal="!!asset.goal_type"
                    :has-analysis="!!asset.latest_analysis && asset.latest_analysis.status === 'complete'"
                />

                <!-- Generated Image Previews -->
                <GeneratedImagePreview
                    v-for="img in generatedImages"
                    :key="img.id"
                    :generated-image="img"
                    :original-url="asset.url"
                    @regenerate="showGenerateModal = true"
                />

                <!-- Improvement comparison (when asset is a revision) -->
                <ImprovementComparison
                    v-if="asset.parent"
                    :parent-asset="asset.parent"
                    :current-score="asset.latest_analysis?.overall_score"
                />

                <!-- Upload revision CTA -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-4 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Improve this asset?</p>
                        <p class="text-xs text-gray-500">Upload a revised version to track score improvements.</p>
                    </div>
                    <Link
                        :href="route('assets.create', { parent_id: asset.id })"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-indigo-600 border border-transparent rounded-md text-sm text-white hover:bg-indigo-700"
                    >
                        Upload Revision
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
