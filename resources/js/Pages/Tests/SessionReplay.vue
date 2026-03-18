<script setup>
import { ref, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import SessionPlayer from '@/Components/Replay/SessionPlayer.vue';
import {
    ArrowLeftIcon,
    EyeIcon,
    CursorArrowRaysIcon,
    ViewfinderCircleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    session: Object,
    test: Object,
    assetUrl: String,
});

const loading = ref(true);
const error = ref(null);
const timeline = ref([]);
const fixations = ref([]);
const duration = ref(0);
const eventCounts = ref({ gaze: 0, mouse: 0, fixations: 0 });

const showGaze = ref(true);
const showMouse = ref(true);
const showFixations = ref(true);

onMounted(async () => {
    try {
        const response = await fetch(route('sessions.replay.events', props.session.id));
        if (!response.ok) throw new Error('Failed to load replay data');
        const data = await response.json();
        timeline.value = data.timeline;
        fixations.value = data.fixations;
        duration.value = data.duration;
        eventCounts.value = data.event_counts;
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
});

const formatDuration = (ms) => {
    if (!ms) return '—';
    const sec = Math.round(ms / 1000);
    return sec < 60 ? `${sec}s` : `${Math.floor(sec / 60)}m ${sec % 60}s`;
};
</script>

<template>
    <AppLayout :title="`Session #${session.id} Replay`">
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('tests.show', test.id)"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                >
                    <ArrowLeftIcon class="h-5 w-5" />
                </Link>
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                        Session #{{ session.id }} Replay
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ test.name }}
                    </p>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Session info bar -->
                <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4">
                    <div class="flex flex-wrap gap-6 text-sm">
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">Status</span>
                            <span class="ml-2 capitalize font-medium text-gray-900 dark:text-gray-100">{{ session.status }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">Duration</span>
                            <span class="ml-2 font-medium text-gray-900 dark:text-gray-100">{{ formatDuration(session.duration_ms) }}</span>
                        </div>
                        <div v-if="session.calibration_accuracy">
                            <span class="text-gray-500 dark:text-gray-400">Calibration</span>
                            <span class="ml-2 font-medium" :class="session.calibration_accuracy >= 0.7 ? 'text-green-600' : 'text-yellow-600'">
                                {{ Math.round(session.calibration_accuracy * 100) }}%
                            </span>
                        </div>
                        <div v-if="!loading">
                            <span class="text-gray-500 dark:text-gray-400">Events</span>
                            <span class="ml-2 font-medium text-gray-900 dark:text-gray-100">
                                {{ eventCounts.gaze.toLocaleString() }} gaze, {{ eventCounts.mouse.toLocaleString() }} mouse, {{ eventCounts.fixations }} fixations
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Layer toggles -->
                <div class="flex gap-3">
                    <button
                        @click="showGaze = !showGaze"
                        :class="[
                            'inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-sm font-medium transition-colors',
                            showGaze
                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300'
                                : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                        ]"
                    >
                        <EyeIcon class="h-4 w-4" />
                        Eye Gaze
                    </button>
                    <button
                        @click="showMouse = !showMouse"
                        :class="[
                            'inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-sm font-medium transition-colors',
                            showMouse
                                ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300'
                                : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                        ]"
                    >
                        <CursorArrowRaysIcon class="h-4 w-4" />
                        Mouse
                    </button>
                    <button
                        @click="showFixations = !showFixations"
                        :class="[
                            'inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-sm font-medium transition-colors',
                            showFixations
                                ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300'
                                : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                        ]"
                    >
                        <ViewfinderCircleIcon class="h-4 w-4" />
                        Fixations
                    </button>
                </div>

                <!-- Player -->
                <div v-if="loading" class="bg-white dark:bg-gray-800 shadow rounded-lg p-12 text-center">
                    <div class="animate-spin h-8 w-8 border-4 border-indigo-500 border-t-transparent rounded-full mx-auto"></div>
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Loading replay data...</p>
                </div>

                <div v-else-if="error" class="bg-white dark:bg-gray-800 shadow rounded-lg p-12 text-center">
                    <p class="text-red-600 dark:text-red-400 font-medium">{{ error }}</p>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Could not load session events.</p>
                </div>

                <div v-else-if="timeline.length === 0" class="bg-white dark:bg-gray-800 shadow rounded-lg p-12 text-center">
                    <p class="text-gray-500 dark:text-gray-400">No tracking data recorded for this session.</p>
                </div>

                <SessionPlayer
                    v-else
                    :assetUrl="assetUrl"
                    :timeline="timeline"
                    :fixations="fixations"
                    :duration="duration"
                    :showGaze="showGaze"
                    :showMouse="showMouse"
                    :showFixations="showFixations"
                />
            </div>
        </div>
    </AppLayout>
</template>
