<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ScoreTrendChart from '@/Components/ScoreTrendChart.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { getAssetIcon } from '@/Composables/useFormatters';
import { PhotoIcon } from '@heroicons/vue/24/outline';

defineProps({
    assets: Array,
});
</script>

<template>
    <AppLayout title="Portfolio">
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Asset Portfolio
                </h2>
                <Link
                    :href="route('assets.create')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    Upload Asset
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div v-if="assets.length === 0" class="text-center py-12">
                    <PhotoIcon class="mx-auto h-12 w-12 text-gray-400" />
                    <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No assets yet</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Upload your first marketing asset to build your portfolio.</p>
                </div>

                <div v-else class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Asset</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tests</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Score Trend</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="asset in assets" :key="asset.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4">
                                    <Link :href="route('assets.show', asset.id)" class="flex items-center gap-3">
                                        <div class="h-10 w-10 bg-gray-100 dark:bg-gray-700 rounded flex items-center justify-center overflow-hidden flex-shrink-0">
                                            <img
                                                v-if="asset.thumbnail_url"
                                                :src="asset.thumbnail_url"
                                                :alt="asset.name"
                                                class="h-full w-full object-cover"
                                            />
                                            <component v-else :is="getAssetIcon(asset.type)" class="h-5 w-5 text-gray-400" />
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ asset.name || 'Untitled' }}</p>
                                            <p class="text-xs text-gray-500 capitalize">{{ asset.type }}</p>
                                        </div>
                                    </Link>
                                </td>
                                <td class="px-6 py-4">
                                    <StatusBadge :status="asset.status" />
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                    {{ asset.tests_count }}
                                </td>
                                <td class="px-6 py-4">
                                    <ScoreTrendChart :scores="asset.score_history" :width="120" :height="32" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
