<script setup>
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { BellIcon } from '@heroicons/vue/24/outline';
import { formatDate } from '@/Composables/useFormatters';

const props = defineProps({
    notifications: Object,
});

const markRead = (id) => {
    router.post(route('notifications.read', id), {}, {
        preserveScroll: true,
        preserveState: true,
    });
};

const markAllRead = () => {
    router.post(route('notifications.read-all'), {}, {
        preserveScroll: true,
    });
};

const notificationUrl = (notification) => {
    const data = notification.data;
    if (data.asset_id) return route('assets.show', data.asset_id);
    if (data.test_id) return route('tests.show', data.test_id);
    return '#';
};
</script>

<template>
    <AppLayout title="Notifications">
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Notifications
                </h2>
                <button
                    v-if="notifications.data.some(n => !n.read_at)"
                    @click="markAllRead"
                    class="text-sm text-indigo-600 hover:text-indigo-500"
                >
                    Mark all as read
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div v-if="notifications.data.length === 0" class="text-center py-12">
                    <BellIcon class="mx-auto h-12 w-12 text-gray-400" />
                    <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No notifications</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">You're all caught up!</p>
                </div>

                <div v-else class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg overflow-hidden">
                    <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                        <li
                            v-for="notification in notifications.data"
                            :key="notification.id"
                            class="relative"
                        >
                            <Link
                                :href="notificationUrl(notification)"
                                @click="!notification.read_at && markRead(notification.id)"
                                class="block px-6 py-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                                :class="{ 'bg-indigo-50/50 dark:bg-indigo-900/10': !notification.read_at }"
                            >
                                <div class="flex items-start gap-3">
                                    <div
                                        v-if="!notification.read_at"
                                        class="mt-1.5 h-2 w-2 rounded-full bg-indigo-500 flex-shrink-0"
                                    />
                                    <div v-else class="mt-1.5 h-2 w-2 flex-shrink-0" />
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm text-gray-800 dark:text-gray-200" :class="{ 'font-medium': !notification.read_at }">
                                            {{ notification.data?.message ?? 'New notification' }}
                                        </p>
                                        <p class="text-xs text-gray-400 mt-1">{{ formatDate(notification.created_at) }}</p>
                                    </div>
                                </div>
                            </Link>
                        </li>
                    </ul>

                    <!-- Pagination -->
                    <div v-if="notifications.links.length > 3" class="bg-white dark:bg-gray-800 px-4 py-3 border-t border-gray-200 dark:border-gray-700 sm:px-6">
                        <nav class="flex items-center justify-center">
                            <div class="flex gap-2">
                                <Link
                                    v-for="(link, index) in notifications.links"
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
