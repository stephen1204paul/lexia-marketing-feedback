<script setup>
import { Link } from '@inertiajs/vue3';
import { getScoreColor } from '@/Composables/useFormatters';
import { ArrowTrendingUpIcon, ArrowTrendingDownIcon, MinusIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    parentAsset: Object,
    currentScore: Number,
});

const parentScore = props.parentAsset?.latest_analysis?.overall_score ?? null;

const scoreDiff = props.currentScore != null && parentScore != null
    ? props.currentScore - parentScore
    : null;
</script>

<template>
    <div v-if="parentAsset" class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Improvement Tracking</h3>

        <div class="flex items-center gap-8">
            <!-- Original -->
            <div class="flex-1 text-center">
                <Link :href="route('assets.show', parentAsset.id)" class="block group">
                    <div class="bg-gray-100 dark:bg-gray-700 rounded-md overflow-hidden aspect-[4/3] mb-2">
                        <img
                            v-if="parentAsset.thumbnail_url"
                            :src="parentAsset.thumbnail_url"
                            :alt="parentAsset.name"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform"
                        />
                        <div v-else class="w-full h-full flex items-center justify-center text-gray-400 text-sm">No preview</div>
                    </div>
                    <p class="text-xs text-gray-500 truncate">{{ parentAsset.name }}</p>
                    <p v-if="parentScore != null" class="text-2xl font-bold" :class="getScoreColor(parentScore)">
                        {{ parentScore }}
                    </p>
                    <p v-else class="text-sm text-gray-400">Not analyzed</p>
                </Link>
            </div>

            <!-- Arrow / Diff -->
            <div class="flex flex-col items-center gap-1">
                <component
                    :is="scoreDiff > 0 ? ArrowTrendingUpIcon : scoreDiff < 0 ? ArrowTrendingDownIcon : MinusIcon"
                    class="h-8 w-8"
                    :class="{
                        'text-green-500': scoreDiff > 0,
                        'text-red-500': scoreDiff < 0,
                        'text-gray-400': scoreDiff === 0 || scoreDiff == null,
                    }"
                />
                <span
                    v-if="scoreDiff != null"
                    class="text-sm font-bold"
                    :class="{
                        'text-green-600': scoreDiff > 0,
                        'text-red-600': scoreDiff < 0,
                        'text-gray-500': scoreDiff === 0,
                    }"
                >
                    {{ scoreDiff > 0 ? '+' : '' }}{{ scoreDiff }} pts
                </span>
            </div>

            <!-- Current -->
            <div class="flex-1 text-center">
                <div class="bg-indigo-50 dark:bg-indigo-900/20 border-2 border-indigo-200 dark:border-indigo-700 rounded-md p-4">
                    <p class="text-xs text-indigo-600 dark:text-indigo-400 font-medium">Current Version</p>
                    <p v-if="currentScore != null" class="text-2xl font-bold" :class="getScoreColor(currentScore)">
                        {{ currentScore }}
                    </p>
                    <p v-else class="text-sm text-gray-400">Not analyzed yet</p>
                </div>
            </div>
        </div>

        <!-- Upload new revision CTA -->
        <div class="mt-4 text-center">
            <Link
                :href="route('assets.create', { parent_id: parentAsset.id })"
                class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline"
            >
                Upload another revision
            </Link>
        </div>
    </div>
</template>
