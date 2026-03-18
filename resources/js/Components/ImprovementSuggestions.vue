<script setup>
import { ref } from 'vue';
import { LightBulbIcon, ExclamationTriangleIcon, SparklesIcon } from '@heroicons/vue/24/outline';
import ImageGenerationModal from '@/Components/ImageGenerationModal.vue';

const props = defineProps({
    suggestions: {
        type: Array,
        default: () => [],
    },
    assetId: {
        type: Number,
        required: true,
    },
    hasGoal: {
        type: Boolean,
        default: false,
    },
    hasAnalysis: {
        type: Boolean,
        default: false,
    },
});

const showGenerateModal = ref(false);

const priorityConfig = {
    critical: { color: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400', label: 'Critical' },
    high: { color: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400', label: 'High' },
    medium: { color: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400', label: 'Medium' },
};

const getPriorityConfig = (priority) => priorityConfig[priority] || priorityConfig.medium;
</script>

<template>
    <div v-if="suggestions.length > 0" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
                <LightBulbIcon class="h-5 w-5 text-yellow-500" />
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Improvement Suggestions</h3>
                <span class="text-sm text-gray-500">({{ suggestions.length }})</span>
            </div>
            <button
                v-if="hasGoal && hasAnalysis"
                @click="showGenerateModal = true"
                class="inline-flex items-center gap-2 px-3 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 border border-transparent rounded-md text-sm text-white hover:from-purple-700 hover:to-indigo-700"
            >
                <SparklesIcon class="h-4 w-4" />
                Generate Improved Version
            </button>
        </div>

        <div class="space-y-3">
            <div
                v-for="suggestion in suggestions"
                :key="suggestion.id"
                class="border border-gray-200 dark:border-gray-700 rounded-lg p-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span
                                :class="getPriorityConfig(suggestion.priority).color"
                                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                            >
                                {{ getPriorityConfig(suggestion.priority).label }}
                            </span>
                            <h4 class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                {{ suggestion.title }}
                            </h4>
                        </div>

                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                            {{ suggestion.problem }}
                        </p>

                        <div class="flex items-start gap-2">
                            <ExclamationTriangleIcon class="h-4 w-4 text-indigo-500 mt-0.5 flex-shrink-0" />
                            <p class="text-sm text-indigo-700 dark:text-indigo-400">
                                {{ suggestion.suggestion }}
                            </p>
                        </div>

                        <!-- Data points -->
                        <div v-if="suggestion.data_points" class="mt-2 flex flex-wrap gap-2">
                            <span
                                v-for="(value, key) in suggestion.data_points"
                                :key="key"
                                class="inline-flex items-center px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-xs text-gray-600 dark:text-gray-400"
                            >
                                {{ key.replace(/_/g, ' ') }}: {{ typeof value === 'number' ? (value % 1 !== 0 ? value.toFixed(1) : value) : value }}
                            </span>
                        </div>
                    </div>

                    <!-- Region indicator -->
                    <div
                        v-if="suggestion.affected_region"
                        class="flex-shrink-0 w-16 h-12 bg-gray-100 dark:bg-gray-700 rounded relative overflow-hidden"
                        title="Affected region"
                    >
                        <div
                            class="absolute bg-red-400/40 border border-red-500/60 rounded-sm"
                            :style="{
                                left: (suggestion.affected_region.x * 100) + '%',
                                top: (suggestion.affected_region.y * 100) + '%',
                                width: (suggestion.affected_region.width * 100) + '%',
                                height: (suggestion.affected_region.height * 100) + '%',
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>

        <ImageGenerationModal
            v-if="showGenerateModal"
            :asset-id="assetId"
            :suggestions="suggestions"
            @close="showGenerateModal = false"
        />
    </div>
</template>
