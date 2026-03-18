<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { PlusIcon, PhotoIcon } from '@heroicons/vue/24/outline';
import { getAssetIcon, getStatusColor } from '@/Composables/useFormatters';

defineProps({
    assets: Object,
});
</script>

<template>
    <AppLayout title="Assets">
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Marketing Assets
                </h2>
                <Link
                    :href="route('assets.create')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    <PlusIcon class="h-5 w-5" />
                    Upload Asset
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Empty State -->
                <div v-if="assets.data.length === 0" class="text-center py-12">
                    <PhotoIcon class="mx-auto h-12 w-12 text-gray-400" />
                    <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No assets</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by uploading your first marketing asset.</p>
                    <div class="mt-6">
                        <Link
                            :href="route('assets.create')"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                        >
                            <PlusIcon class="h-5 w-5" />
                            Upload Asset
                        </Link>
                    </div>
                </div>

                <!-- Assets Grid -->
                <div v-else>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        <Link
                            v-for="asset in assets.data"
                            :key="asset.id"
                            :href="route('assets.show', asset.id)"
                            class="group relative bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-lg transition-shadow duration-200 overflow-hidden"
                        >
                            <!-- Thumbnail -->
                            <div class="aspect-[4/3] bg-gray-100 dark:bg-gray-700 relative overflow-hidden">
                                <img
                                    v-if="asset.thumbnail_url"
                                    :src="asset.thumbnail_url"
                                    :alt="asset.name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                                />
                                <div v-else class="w-full h-full flex items-center justify-center">
                                    <component :is="getAssetIcon(asset.type)" class="h-16 w-16 text-gray-400" />
                                </div>
                                
                                <!-- Status Badge -->
                                <div class="absolute top-2 right-2">
                                    <span
                                        :class="getStatusColor(asset.status)"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                    >
                                        {{ asset.status }}
                                    </span>
                                </div>
                            </div>

                            <!-- Asset Info -->
                            <div class="p-4">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                                    {{ asset.name || 'Untitled' }}
                                </h3>
                                <div class="mt-2 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                    <component :is="getAssetIcon(asset.type)" class="h-4 w-4" />
                                    <span class="capitalize">{{ asset.type }}</span>
                                    <span>•</span>
                                    <span>{{ new Date(asset.created_at).toLocaleDateString() }}</span>
                                </div>
                            </div>
                        </Link>
                    </div>

                    <!-- Pagination -->
                    <div v-if="assets.links.length > 3" class="mt-8 flex justify-center">
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                            <Link
                                v-for="(link, index) in assets.links"
                                :key="index"
                                :href="link.url"
                                :class="[
                                    link.active
                                        ? 'z-10 bg-indigo-50 border-indigo-500 text-indigo-600'
                                        : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50',
                                    'relative inline-flex items-center px-4 py-2 border text-sm font-medium',
                                    index === 0 ? 'rounded-l-md' : '',
                                    index === assets.links.length - 1 ? 'rounded-r-md' : ''
                                ]"
                                v-html="link.label"
                            />
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
