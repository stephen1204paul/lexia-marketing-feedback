<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import GoalRegionEditor from '@/Components/GoalRegionEditor.vue';

const props = defineProps({
    asset: Object,
});

const goalTypes = [
    { value: null, label: 'No specific goal' },
    { value: 'cta_click', label: 'Drive clicks/CTA' },
    { value: 'whatsapp_lead', label: 'WhatsApp leads' },
    { value: 'form_signup', label: 'Form signups' },
    { value: 'awareness', label: 'Brand awareness' },
    { value: 'engagement', label: 'Engagement' },
];

const form = useForm({
    name: props.asset.name,
    goal_type: props.asset.goal_type ?? null,
    goal_regions: props.asset.goal_regions ?? [],
});

const submit = () => {
    form.put(route('assets.update', props.asset.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout title="Edit Asset">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Edit Asset
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 space-y-6">
                        <!-- Asset Name -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Asset Name
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                placeholder="e.g., Homepage Hero Section"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            />
                            <p v-if="form.errors.name" class="mt-2 text-sm text-red-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Goal Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Asset Goal
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <button
                                    v-for="gt in goalTypes"
                                    :key="gt.value"
                                    type="button"
                                    @click="form.goal_type = gt.value"
                                    :class="[
                                        form.goal_type === gt.value
                                            ? 'bg-indigo-50 border-indigo-500 text-indigo-700 dark:bg-indigo-900/30 dark:border-indigo-400 dark:text-indigo-300'
                                            : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300',
                                        'px-3 py-2 border-2 rounded-lg text-sm font-medium transition-colors text-center'
                                    ]"
                                >
                                    {{ gt.label }}
                                </button>
                            </div>
                            <p v-if="form.errors.goal_type" class="mt-2 text-sm text-red-600">
                                {{ form.errors.goal_type }}
                            </p>
                        </div>

                        <!-- Goal Regions -->
                        <div v-if="form.goal_type && asset.url">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Goal Regions
                            </label>
                            <p class="text-xs text-gray-500 mb-3">
                                Mark the areas on the asset where the goal action should happen (e.g., CTA button location).
                            </p>
                            <GoalRegionEditor
                                :asset-url="asset.url"
                                v-model="form.goal_regions"
                            />
                            <p v-if="form.errors.goal_regions" class="mt-2 text-sm text-red-600">
                                {{ form.errors.goal_regions }}
                            </p>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end gap-4">
                            <a
                                :href="route('assets.show', asset.id)"
                                class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-900"
                            >
                                Cancel
                            </a>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="form.processing">Saving...</span>
                                <span v-else>Save Changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
