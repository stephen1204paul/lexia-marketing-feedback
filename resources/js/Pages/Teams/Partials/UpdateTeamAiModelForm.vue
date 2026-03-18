<script setup>
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    team: Object,
    availableModels: Object,
});

const form = useForm({
    ai_model: props.team.ai_model || Object.keys(props.availableModels)[0] || '',
    auto_analyze_on_upload: props.team.auto_analyze_on_upload ?? false,
});

const updateAiModel = () => {
    form.put(route('teams.ai-settings.update', props.team), {
        errorBag: 'updateTeamAiModel',
        preserveScroll: true,
    });
};

const groupedModels = () => {
    const groups = {};
    for (const [key, model] of Object.entries(props.availableModels)) {
        const provider = model.provider_label;
        if (!groups[provider]) {
            groups[provider] = [];
        }
        groups[provider].push({ key, ...model });
    }
    return groups;
};
</script>

<template>
    <FormSection @submitted="updateAiModel">
        <template #title>
            AI Model
        </template>

        <template #description>
            Choose the default AI model for analyzing marketing assets. Different models offer different trade-offs in speed, cost, and analysis quality.
        </template>

        <template #form>
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="ai_model" value="Default Model" />

                <select
                    id="ai_model"
                    v-model="form.ai_model"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"
                >
                    <optgroup
                        v-for="(models, provider) in groupedModels()"
                        :key="provider"
                        :label="provider"
                    >
                        <option
                            v-for="model in models"
                            :key="model.key"
                            :value="model.key"
                        >
                            {{ model.label }}
                        </option>
                    </optgroup>
                </select>

                <InputError :message="form.errors.ai_model" class="mt-2" />
            </div>

            <div class="col-span-6 sm:col-span-4">
                <label class="flex items-center gap-3">
                    <input
                        type="checkbox"
                        v-model="form.auto_analyze_on_upload"
                        class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:focus:ring-offset-gray-800"
                    />
                    <div>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Auto-analyze on upload</span>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Automatically start AI analysis when a new asset is uploaded.</p>
                    </div>
                </label>
                <InputError :message="form.errors.auto_analyze_on_upload" class="mt-2" />
            </div>
        </template>

        <template #actions>
            <ActionMessage :on="form.recentlySuccessful" class="me-3">
                Saved.
            </ActionMessage>

            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                Save
            </PrimaryButton>
        </template>
    </FormSection>
</template>
