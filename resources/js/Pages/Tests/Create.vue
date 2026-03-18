<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    asset: Object,
    assets: Array,
});

const form = useForm({
    asset_id: props.asset?.id || '',
    name: '',
    description: '',
    target_testers: 10,
    expires_at: '',
    settings: {
        duration: 60,
        eye_tracking_required: false,
        survey_questions: [],
    },
});

const submit = () => {
    form.post(route('tests.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout title="Create Test">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Create New Test
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 space-y-6">
                        <!-- Asset Selection -->
                        <div>
                            <label for="asset_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Select Asset <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="asset_id"
                                v-model="form.asset_id"
                                :disabled="!!asset"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100 disabled:opacity-50"
                            >
                                <option value="">Select an asset...</option>
                                <option v-for="assetOption in assets" :key="assetOption.id" :value="assetOption.id">
                                    {{ assetOption.name || 'Untitled' }} ({{ assetOption.type }})
                                </option>
                            </select>
                            <p v-if="form.errors.asset_id" class="mt-2 text-sm text-red-600">
                                {{ form.errors.asset_id }}
                            </p>
                        </div>

                        <!-- Test Name -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Test Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                placeholder="e.g., Homepage Usability Test"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            />
                            <p v-if="form.errors.name" class="mt-2 text-sm text-red-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Description -->
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Description
                            </label>
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="3"
                                placeholder="What should testers focus on?"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            ></textarea>
                            <p v-if="form.errors.description" class="mt-2 text-sm text-red-600">
                                {{ form.errors.description }}
                            </p>
                        </div>

                        <!-- Target Testers -->
                        <div>
                            <label for="target_testers" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Target Number of Testers <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="target_testers"
                                v-model.number="form.target_testers"
                                type="number"
                                min="1"
                                max="1000"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            />
                            <p class="mt-1 text-xs text-gray-500">
                                How many completed sessions do you need?
                            </p>
                            <p v-if="form.errors.target_testers" class="mt-2 text-sm text-red-600">
                                {{ form.errors.target_testers }}
                            </p>
                        </div>

                        <!-- Session Duration -->
                        <div>
                            <label for="duration" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Session Duration (seconds)
                            </label>
                            <input
                                id="duration"
                                v-model.number="form.settings.duration"
                                type="number"
                                min="10"
                                max="300"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            />
                            <p class="mt-1 text-xs text-gray-500">
                                How long should testers view the asset? (10-300 seconds)
                            </p>
                        </div>

                        <!-- Eye Tracking Option -->
                        <div class="flex items-start">
                            <div class="flex items-center h-5">
                                <input
                                    id="eye_tracking"
                                    v-model="form.settings.eye_tracking_required"
                                    type="checkbox"
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div class="ml-3 text-sm">
                                <label for="eye_tracking" class="font-medium text-gray-700 dark:text-gray-300">
                                    Require Eye Tracking
                                </label>
                                <p class="text-gray-500">
                                    Testers will need to enable their webcam for eye tracking. This will produce more accurate heatmaps but may reduce participation.
                                </p>
                            </div>
                        </div>

                        <!-- Expiry Date -->
                        <div>
                            <label for="expires_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Expiry Date (Optional)
                            </label>
                            <input
                                id="expires_at"
                                v-model="form.expires_at"
                                type="datetime-local"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            />
                            <p class="mt-1 text-xs text-gray-500">
                                After this date, testers won't be able to start new sessions
                            </p>
                            <p v-if="form.errors.expires_at" class="mt-2 text-sm text-red-600">
                                {{ form.errors.expires_at }}
                            </p>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                            <a
                                :href="route('tests.index')"
                                class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-900"
                            >
                                Cancel
                            </a>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="form.processing">Creating...</span>
                                <span v-else>Create Test</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
