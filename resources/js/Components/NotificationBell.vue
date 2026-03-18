<script setup>
import { ref, computed } from 'vue';
import { router, usePage, Link } from '@inertiajs/vue3';
import { BellIcon } from '@heroicons/vue/24/outline';

const page = usePage();
const showDropdown = ref(false);
const notifications = ref([]);
const loading = ref(false);

const unreadCount = computed(() => page.props.unreadNotificationCount ?? 0);

const fetchNotifications = async () => {
    if (loading.value) return;
    loading.value = true;

    try {
        const response = await fetch(route('notifications.index'), {
            headers: {
                'Accept': 'application/json',
                'X-Inertia': 'true',
                'X-Inertia-Version': page.version,
            },
        });
        const data = await response.json();
        notifications.value = data.props?.notifications?.data ?? [];
    } catch {
        notifications.value = [];
    } finally {
        loading.value = false;
    }
};

const toggle = () => {
    showDropdown.value = !showDropdown.value;
    if (showDropdown.value) {
        fetchNotifications();
    }
};

const markRead = async (id) => {
    await fetch(route('notifications.read', id), {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': page.props.csrf_token || document.querySelector('meta[name="csrf-token"]')?.content,
            'Accept': 'application/json',
        },
    });
    notifications.value = notifications.value.map(n =>
        n.id === id ? { ...n, read_at: new Date().toISOString() } : n
    );
    router.reload({ only: ['unreadNotificationCount'] });
};

const markAllRead = async () => {
    await fetch(route('notifications.read-all'), {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': page.props.csrf_token || document.querySelector('meta[name="csrf-token"]')?.content,
            'Accept': 'application/json',
        },
    });
    notifications.value = notifications.value.map(n => ({ ...n, read_at: n.read_at || new Date().toISOString() }));
    router.reload({ only: ['unreadNotificationCount'] });
};

const notificationUrl = (notification) => {
    const data = notification.data;
    if (data.asset_id) return route('assets.show', data.asset_id);
    if (data.test_id) return route('tests.show', data.test_id);
    return route('notifications.index');
};

const handleClick = (notification) => {
    if (!notification.read_at) {
        markRead(notification.id);
    }
    showDropdown.value = false;
    router.visit(notificationUrl(notification));
};

const timeAgo = (date) => {
    const d = new Date(date);
    const now = new Date();
    const diffMs = now - d;
    const diffMins = Math.floor(diffMs / 60000);
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    const diffHours = Math.floor(diffMs / 3600000);
    if (diffHours < 24) return `${diffHours}h ago`;
    const diffDays = Math.floor(diffMs / 86400000);
    if (diffDays < 7) return `${diffDays}d ago`;
    return d.toLocaleDateString();
};
</script>

<template>
    <div class="relative">
        <button
            @click="toggle"
            class="relative inline-flex items-center p-1.5 text-gray-500 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 rounded-md"
        >
            <BellIcon class="h-5 w-5" />
            <span
                v-if="unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-red-500 rounded-full"
            >
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown -->
        <div
            v-if="showDropdown"
            class="absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md shadow-lg z-50"
        >
            <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Notifications</h3>
                <button
                    v-if="unreadCount > 0"
                    @click="markAllRead"
                    class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline"
                >
                    Mark all read
                </button>
            </div>

            <div v-if="loading" class="px-4 py-6 text-center text-sm text-gray-400">
                Loading...
            </div>

            <ul v-else-if="notifications.length" class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700">
                <li
                    v-for="notification in notifications.slice(0, 10)"
                    :key="notification.id"
                    @click="handleClick(notification)"
                    class="px-4 py-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                    :class="{ 'bg-indigo-50/50 dark:bg-indigo-900/10': !notification.read_at }"
                >
                    <p class="text-sm text-gray-800 dark:text-gray-200" :class="{ 'font-medium': !notification.read_at }">
                        {{ notification.data?.message ?? 'New notification' }}
                    </p>
                    <p class="text-xs text-gray-400 mt-0.5">{{ timeAgo(notification.created_at) }}</p>
                </li>
            </ul>

            <div v-else class="px-4 py-6 text-center text-sm text-gray-400">
                No notifications yet.
            </div>

            <div class="border-t border-gray-200 dark:border-gray-700 px-4 py-2">
                <Link
                    :href="route('notifications.index')"
                    class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline"
                    @click="showDropdown = false"
                >
                    View all notifications
                </Link>
            </div>
        </div>

        <!-- Click outside to close -->
        <div v-if="showDropdown" class="fixed inset-0 z-40" @click="showDropdown = false" />
    </div>
</template>
