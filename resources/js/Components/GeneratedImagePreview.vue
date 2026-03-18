<script setup>
import { router } from '@inertiajs/vue3';
import { SparklesIcon, ArrowPathIcon, CheckCircleIcon, XCircleIcon } from '@heroicons/vue/24/outline';
import { parseModelLabel } from '@/Composables/useFormatters';

const props = defineProps({
    generatedImage: {
        type: Object,
        required: true,
    },
    originalUrl: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['regenerate']);

const promote = () => {
    router.post(route('generated-images.promote', props.generatedImage.id));
};

const modeLabels = {
    full_redesign: 'Full Redesign',
    edit_region: 'Region Edit',
};

const statusConfig = {
    queued: { label: 'Queued', color: 'text-gray-500', icon: ArrowPathIcon },
    processing: { label: 'Generating...', color: 'text-blue-500', icon: ArrowPathIcon },
    complete: { label: 'Complete', color: 'text-green-500', icon: CheckCircleIcon },
    failed: { label: 'Failed', color: 'text-red-500', icon: XCircleIcon },
};

const getStatus = () => statusConfig[props.generatedImage.status] || statusConfig.queued;
</script>

<template>
    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
        <div class="flex items-center gap-2 mb-4">
            <SparklesIcon class="h-5 w-5 text-purple-500" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">AI Generated Preview</h3>
            <span class="text-xs px-2 py-0.5 rounded bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400">
                {{ modeLabels[generatedImage.mode] || generatedImage.mode }}
            </span>
        </div>

        <!-- Processing state -->
        <div v-if="generatedImage.status === 'queued' || generatedImage.status === 'processing'" class="text-center py-12">
            <ArrowPathIcon class="h-8 w-8 text-blue-500 animate-spin mx-auto mb-3" />
            <p class="text-sm text-gray-500 dark:text-gray-400">Generating improved version...</p>
            <p class="text-xs text-gray-400 mt-1">This may take up to 2 minutes.</p>
        </div>

        <!-- Failed state -->
        <div v-else-if="generatedImage.status === 'failed'" class="text-center py-8">
            <XCircleIcon class="h-8 w-8 text-red-500 mx-auto mb-3" />
            <p class="text-sm text-red-600 dark:text-red-400">Image generation failed.</p>
            <p v-if="generatedImage.metadata?.error" class="text-xs text-gray-500 mt-1">{{ generatedImage.metadata.error }}</p>
            <button
                @click="emit('regenerate')"
                class="mt-3 inline-flex items-center gap-1 px-3 py-1.5 text-sm text-indigo-600 dark:text-indigo-400 hover:underline"
            >
                <ArrowPathIcon class="h-4 w-4" />
                Try Again
            </button>
        </div>

        <!-- Complete state with side-by-side comparison -->
        <div v-else-if="generatedImage.status === 'complete'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Original -->
                <div>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Original</p>
                    <div class="bg-gray-100 dark:bg-gray-700 rounded-md overflow-hidden">
                        <img v-if="originalUrl" :src="originalUrl" alt="Original" class="w-full" />
                        <div v-else class="p-8 text-center text-gray-500 text-sm">No preview</div>
                    </div>
                </div>

                <!-- Generated -->
                <div>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">AI Improved</p>
                    <div class="bg-gray-100 dark:bg-gray-700 rounded-md overflow-hidden ring-2 ring-purple-500/30">
                        <img v-if="generatedImage.url" :src="generatedImage.url" alt="Generated" class="w-full" />
                        <div v-else class="p-8 text-center text-gray-500 text-sm">No preview</div>
                    </div>
                </div>
            </div>

            <!-- Metadata -->
            <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                <span>Model: {{ parseModelLabel(generatedImage.model, {}) || generatedImage.model }}</span>
                <span v-if="generatedImage.processing_time_ms">
                    Time: {{ (generatedImage.processing_time_ms / 1000).toFixed(1) }}s
                </span>
            </div>

            <!-- Actions -->
            <div class="flex items-center gap-3">
                <button
                    v-if="!generatedImage.promoted_asset_id"
                    @click="promote"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 border border-transparent rounded-md text-sm text-white hover:bg-green-700"
                >
                    <CheckCircleIcon class="h-4 w-4" />
                    Use This Version
                </button>
                <span v-else class="inline-flex items-center gap-1 text-sm text-green-600 dark:text-green-400">
                    <CheckCircleIcon class="h-4 w-4" />
                    Promoted to revision
                </span>

                <button
                    @click="emit('regenerate')"
                    class="inline-flex items-center gap-1 px-3 py-2 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200"
                >
                    <ArrowPathIcon class="h-4 w-4" />
                    Regenerate
                </button>
            </div>
        </div>
    </div>
</template>
