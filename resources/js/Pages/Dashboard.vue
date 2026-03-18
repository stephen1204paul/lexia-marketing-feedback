<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ScoreTrendChart from '@/Components/ScoreTrendChart.vue';
import {
    PhotoIcon,
    BeakerIcon,
    UsersIcon,
    SparklesIcon,
    PlusIcon,
    ArrowRightIcon,
    ClockIcon,
    XMarkIcon,
    LightBulbIcon,
} from '@heroicons/vue/24/outline';
import { getStatusColor, getScoreColor, getAssetIcon, formatDate } from '@/Composables/useFormatters';

const props = defineProps({
    stats: Object,
    recentAssets: Array,
    recentTests: Array,
    prompts: {
        type: Array,
        default: () => [],
    },
    scoreTrend: {
        type: Array,
        default: () => [],
    },
});

const dismissedPrompts = ref(new Set());
const dismissPrompt = (index) => dismissedPrompts.value.add(index);
const visiblePrompts = () => props.prompts.filter((_, i) => !dismissedPrompts.value.has(i));
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 tracking-tight">
                Dashboard
            </h2>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <!-- Total Assets -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 dark:bg-gray-800">
                                <PhotoIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            </div>
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Assets</p>
                                <p class="text-xl font-semibold text-gray-900 dark:text-gray-100 tabular-nums font-mono">{{ stats.total_assets }}</p>
                            </div>
                        </div>
                        <div v-if="stats.assets_by_status" class="mt-3 flex gap-1.5 flex-wrap">
                            <span
                                v-for="(count, status) in stats.assets_by_status"
                                :key="status"
                                :class="getStatusColor(status)"
                                class="inline-flex items-center px-1.5 py-0.5 rounded text-2xs font-medium"
                            >
                                {{ count }} {{ status }}
                            </span>
                        </div>
                    </div>

                    <!-- Active Tests -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 dark:bg-gray-800">
                                <BeakerIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            </div>
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Active Tests</p>
                                <p class="text-xl font-semibold text-gray-900 dark:text-gray-100 tabular-nums font-mono">{{ stats.active_tests }}</p>
                            </div>
                        </div>
                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-mono tabular-nums">{{ stats.total_tests }}</span> total tests
                        </p>
                    </div>

                    <!-- Completed Sessions -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 dark:bg-gray-800">
                                <UsersIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            </div>
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Completed Sessions</p>
                                <p class="text-xl font-semibold text-gray-900 dark:text-gray-100 tabular-nums font-mono">{{ stats.completed_sessions }}</p>
                            </div>
                        </div>
                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-mono tabular-nums">{{ stats.total_sessions }}</span> total sessions
                        </p>
                    </div>

                    <!-- Avg AI Score -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 dark:bg-gray-800">
                                <SparklesIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            </div>
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Avg AI Score</p>
                                <p class="text-xl font-semibold tabular-nums font-mono" :class="stats.avg_score ? getScoreColor(stats.avg_score) : 'text-gray-400 dark:text-gray-500'">
                                    {{ stats.avg_score || '—' }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center gap-2">
                            <ScoreTrendChart v-if="scoreTrend.length >= 2" :scores="scoreTrend" :width="80" :height="24" />
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                <span class="font-mono tabular-nums">{{ stats.total_analyses }}</span> analyses
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Smart Prompts -->
                <div v-if="visiblePrompts().length" class="space-y-2">
                    <div
                        v-for="(prompt, index) in prompts"
                        :key="index"
                        v-show="!dismissedPrompts.has(index)"
                        class="bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 rounded-lg px-4 py-2.5 flex items-center justify-between gap-4"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <LightBulbIcon class="h-4 w-4 text-indigo-500 flex-shrink-0" />
                            <p class="text-sm text-indigo-800 dark:text-indigo-200 truncate">{{ prompt.message }}</p>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <Link
                                :href="prompt.action_url"
                                class="inline-flex items-center px-2.5 py-1 bg-indigo-600 text-white text-xs font-medium rounded hover:bg-indigo-700 transition-colors"
                            >
                                {{ prompt.action_label }}
                            </Link>
                            <button @click="dismissPrompt(index)" class="p-1 text-indigo-400 hover:text-indigo-600 transition-colors">
                                <XMarkIcon class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="flex gap-2">
                    <Link
                        :href="route('assets.create')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 transition-colors"
                    >
                        <PlusIcon class="h-3.5 w-3.5" />
                        Upload Asset
                    </Link>
                    <Link
                        :href="route('tests.create')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-sm font-medium text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
                    >
                        <PlusIcon class="h-3.5 w-3.5" />
                        Create Test
                    </Link>
                </div>

                <!-- Recent Activity -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Recent Assets -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg">
                        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Recent Assets</h3>
                            <Link :href="route('assets.index')" class="text-xs text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 flex items-center gap-1 transition-colors">
                                View all
                                <ArrowRightIcon class="h-3 w-3" />
                            </Link>
                        </div>
                        <ul v-if="recentAssets.length" class="divide-y divide-gray-100 dark:divide-gray-800">
                            <li v-for="asset in recentAssets" :key="asset.id">
                                <Link :href="route('assets.show', asset.id)" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <div class="flex-shrink-0 h-8 w-8 bg-gray-100 dark:bg-gray-800 rounded overflow-hidden flex items-center justify-center">
                                        <img
                                            v-if="asset.thumbnail_url"
                                            :src="asset.thumbnail_url"
                                            :alt="asset.name"
                                            class="h-full w-full object-cover"
                                        />
                                        <component v-else :is="getAssetIcon(asset.type)" class="h-4 w-4 text-gray-400" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ asset.name || 'Untitled' }}</p>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span :class="getStatusColor(asset.status)" class="inline-flex items-center px-1.5 py-0.5 rounded text-2xs font-medium">
                                                {{ asset.status }}
                                            </span>
                                            <span v-if="asset.latest_analysis" class="text-xs font-mono tabular-nums" :class="getScoreColor(asset.latest_analysis.overall_score)">
                                                {{ asset.latest_analysis.overall_score }}
                                            </span>
                                        </div>
                                    </div>
                                    <span class="flex-shrink-0 text-2xs text-gray-400 font-mono tabular-nums">
                                        {{ formatDate(asset.created_at) }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                        <div v-else class="px-4 py-8 text-center">
                            <PhotoIcon class="mx-auto h-8 w-8 text-gray-300 dark:text-gray-600 mb-2" />
                            <p class="text-sm text-gray-500 dark:text-gray-400">No assets yet</p>
                            <Link :href="route('assets.create')" class="text-xs text-indigo-600 hover:text-indigo-500 mt-1 inline-block">Upload your first asset</Link>
                        </div>
                    </div>

                    <!-- Recent Tests -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg">
                        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Recent Tests</h3>
                            <Link :href="route('tests.index')" class="text-xs text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 flex items-center gap-1 transition-colors">
                                View all
                                <ArrowRightIcon class="h-3 w-3" />
                            </Link>
                        </div>
                        <ul v-if="recentTests.length" class="divide-y divide-gray-100 dark:divide-gray-800">
                            <li v-for="test in recentTests" :key="test.id">
                                <Link :href="route('tests.show', test.id)" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <div class="flex-shrink-0 h-8 w-8 bg-gray-100 dark:bg-gray-800 rounded flex items-center justify-center">
                                        <BeakerIcon class="h-4 w-4 text-gray-400" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ test.title || 'Untitled Test' }}</p>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span :class="getStatusColor(test.status)" class="inline-flex items-center px-1.5 py-0.5 rounded text-2xs font-medium">
                                                {{ test.status }}
                                            </span>
                                            <span class="text-2xs text-gray-500 dark:text-gray-400 font-mono tabular-nums">
                                                {{ test.completed_sessions_count }}<span v-if="test.target_testers">/{{ test.target_testers }}</span>
                                            </span>
                                        </div>
                                    </div>
                                    <span class="flex-shrink-0 text-2xs text-gray-400 font-mono tabular-nums">
                                        {{ formatDate(test.created_at) }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                        <div v-else class="px-4 py-8 text-center">
                            <BeakerIcon class="mx-auto h-8 w-8 text-gray-300 dark:text-gray-600 mb-2" />
                            <p class="text-sm text-gray-500 dark:text-gray-400">No tests yet</p>
                            <Link :href="route('tests.create')" class="text-xs text-indigo-600 hover:text-indigo-500 mt-1 inline-block">Create your first test</Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
