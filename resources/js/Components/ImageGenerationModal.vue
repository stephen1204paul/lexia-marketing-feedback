<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { SparklesIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    assetId: {
        type: Number,
        required: true,
    },
    suggestions: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close']);

const form = useForm({
    mode: 'full_redesign',
    custom_prompt: '',
});

const submit = () => {
    form.post(route('assets.generate-image', props.assetId), {
        onSuccess: () => emit('close'),
    });
};

const modeOptions = [
    {
        value: 'full_redesign',
        label: 'Full Redesign',
        description: 'Generate a completely new version of the asset based on improvement suggestions.',
    },
    {
        value: 'edit_region',
        label: 'Edit Goal Region',
        description: 'Modify the goal region area while keeping the overall layout intact.',
    },
];
</script>

<template>
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="emit('close')">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <SparklesIcon class="h-5 w-5 text-purple-500" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Generate Improved Image</h3>
                    </div>
                    <button @click="emit('close')" class="text-gray-400 hover:text-gray-500">
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </div>

                <!-- Mode selection -->
                <div class="space-y-3 mb-4">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Generation Mode</label>
                    <div class="space-y-2">
                        <label
                            v-for="option in modeOptions"
                            :key="option.value"
                            class="flex items-start gap-3 p-3 border rounded-lg cursor-pointer transition-colors"
                            :class="form.mode === option.value
                                ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20'
                                : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                        >
                            <input
                                type="radio"
                                v-model="form.mode"
                                :value="option.value"
                                class="mt-1 text-indigo-600 focus:ring-indigo-500"
                            />
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ option.label }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ option.description }}</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Suggestions summary -->
                <div v-if="suggestions.length > 0" class="mb-4">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Will address {{ suggestions.length }} suggestion{{ suggestions.length > 1 ? 's' : '' }}:
                    </p>
                    <ul class="text-xs text-gray-500 dark:text-gray-400 space-y-1">
                        <li v-for="(s, i) in suggestions.slice(0, 3)" :key="i" class="flex items-start gap-1">
                            <span class="text-gray-400">{{ i + 1 }}.</span>
                            <span>{{ s.title }}</span>
                        </li>
                        <li v-if="suggestions.length > 3" class="text-gray-400 italic">
                            +{{ suggestions.length - 3 }} more
                        </li>
                    </ul>
                </div>

                <!-- Custom prompt -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Custom Instructions (optional)
                    </label>
                    <textarea
                        v-model="form.custom_prompt"
                        rows="3"
                        class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Add specific instructions for the generation..."
                        maxlength="500"
                    />
                    <p class="text-xs text-gray-400 mt-1">{{ form.custom_prompt.length }}/500</p>
                </div>

                <!-- Error -->
                <p v-if="form.errors.mode || form.errors.custom_prompt" class="text-sm text-red-600 mb-3">
                    {{ form.errors.mode || form.errors.custom_prompt }}
                </p>

                <!-- Actions -->
                <div class="flex justify-end gap-3">
                    <button
                        @click="emit('close')"
                        class="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-md"
                    >
                        Cancel
                    </button>
                    <button
                        @click="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 text-sm text-white rounded-md hover:from-purple-700 hover:to-indigo-700 disabled:opacity-50"
                    >
                        <SparklesIcon class="h-4 w-4" />
                        <span v-if="form.processing">Generating...</span>
                        <span v-else>Generate</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
