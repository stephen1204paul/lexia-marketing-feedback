<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { BeakerIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    assetId: [Number, String],
    availableModels: Object,
});

const emit = defineEmits(['close']);

const selectedModels = ref([]);

const groupedModels = computed(() => {
    const groups = {};
    for (const [key, model] of Object.entries(props.availableModels)) {
        const provider = model.provider_label;
        if (!groups[provider]) {
            groups[provider] = [];
        }
        groups[provider].push({ key, ...model });
    }
    return groups;
});

const toggleModel = (key) => {
    const idx = selectedModels.value.indexOf(key);
    if (idx >= 0) {
        selectedModels.value.splice(idx, 1);
    } else if (selectedModels.value.length < 5) {
        selectedModels.value.push(key);
    }
};

const canSubmit = computed(() => selectedModels.value.length >= 2);

const submitting = ref(false);

const runEval = () => {
    submitting.value = true;
    router.post(route('assets.evaluate', props.assetId), {
        models: selectedModels.value,
    }, {
        onFinish: () => {
            submitting.value = false;
            emit('close');
        },
    });
};
</script>

<template>
    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-900">
        <div class="flex items-center gap-2 mb-3">
            <BeakerIcon class="h-5 w-5 text-indigo-500" />
            <h4 class="text-sm font-medium text-gray-800 dark:text-gray-100">Model Evaluation</h4>
            <span class="text-xs text-gray-400">Select 2-5 models to compare</span>
        </div>

        <div class="space-y-3">
            <div v-for="(models, provider) in groupedModels" :key="provider">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">{{ provider }}</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="model in models"
                        :key="model.key"
                        @click="toggleModel(model.key)"
                        :class="[
                            'px-3 py-1.5 text-xs font-medium rounded-md border transition-colors',
                            selectedModels.includes(model.key)
                                ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-400'
                                : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:border-gray-400 dark:hover:border-gray-500'
                        ]"
                    >
                        {{ model.label }}
                    </button>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 mt-4">
            <button
                @click="runEval"
                :disabled="!canSubmit || submitting"
                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <BeakerIcon class="h-4 w-4" />
                {{ submitting ? 'Starting...' : `Run Evaluation (${selectedModels.length})` }}
            </button>
            <button
                @click="$emit('close')"
                class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
            >
                Cancel
            </button>
        </div>
    </div>
</template>
