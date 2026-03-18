<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { PlusIcon, BeakerIcon } from '@heroicons/vue/24/outline';
import { getStatusColor } from '@/Composables/useFormatters';

defineProps({
    tests: Object,
});
</script>

<template>
    <AppLayout title="Tests">
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Tests
                </h2>
                <Link
                    :href="route('tests.create')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    <PlusIcon class="h-5 w-5" />
                    New Test
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Empty State -->
                <div v-if="tests.data.length === 0" class="text-center py-12">
                    <BeakerIcon class="mx-auto h-12 w-12 text-gray-400" />
                    <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No tests</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by creating a test for your asset.</p>
                    <div class="mt-6">
                        <Link
                            :href="route('tests.create')"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                        >
                            <PlusIcon class="h-5 w-5" />
                            Create Test
                        </Link>
                    </div>
                </div>

                <!-- Tests List -->
                <div v-else class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg overflow-hidden">
                    <ul role="list" class="divide-y divide-gray-200 dark:divide-gray-700">
                        <li v-for="test in tests.data" :key="test.id">
                            <Link :href="route('tests.show', test.id)" class="block hover:bg-gray-50 dark:hover:bg-gray-700">
                                <div class="px-4 py-4 sm:px-6">
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-3">
                                                <p class="text-sm font-medium text-indigo-600 dark:text-indigo-400 truncate">
                                                    {{ test.name }}
                                                </p>
                                                <span
                                                    :class="getStatusColor(test.status)"
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                >
                                                    {{ test.status }}
                                                </span>
                                            </div>
                                            <div class="mt-2 flex items-center gap-4 text-sm text-gray-500 dark:text-gray-400">
                                                <span>Asset: {{ test.asset?.name || 'Unknown' }}</span>
                                                <span>•</span>
                                                <span>Target: {{ test.target_testers }} testers</span>
                                                <span>•</span>
                                                <span>Completed: {{ test.completed_sessions_count }}</span>
                                            </div>
                                        </div>
                                        <div class="ml-5 flex-shrink-0">
                                            <div class="text-right">
                                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                    {{ test.progress_percentage }}% Complete
                                                </div>
                                                <div class="mt-1 w-32 bg-gray-200 rounded-full h-2 dark:bg-gray-700">
                                                    <div
                                                        class="bg-indigo-600 h-2 rounded-full"
                                                        :style="{ width: test.progress_percentage + '%' }"
                                                    ></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Link>
                        </li>
                    </ul>

                    <!-- Pagination -->
                    <div v-if="tests.links.length > 3" class="bg-white dark:bg-gray-800 px-4 py-3 border-t border-gray-200 dark:border-gray-700 sm:px-6">
                        <nav class="flex items-center justify-center">
                            <div class="flex gap-2">
                                <Link
                                    v-for="(link, index) in tests.links"
                                    :key="index"
                                    :href="link.url"
                                    :class="[
                                        link.active
                                            ? 'bg-indigo-50 border-indigo-500 text-indigo-600'
                                            : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50',
                                        'relative inline-flex items-center px-4 py-2 border text-sm font-medium rounded-md'
                                    ]"
                                    v-html="link.label"
                                />
                            </div>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
