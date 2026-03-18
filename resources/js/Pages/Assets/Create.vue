<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { PhotoIcon, ArrowUpTrayIcon, GlobeAltIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    parentAsset: {
        type: Object,
        default: null,
    },
});

const uploadType = ref('file');
const isDragging = ref(false);
const filePreview = ref(null);

const goalTypes = [
    { value: null, label: 'No specific goal' },
    { value: 'cta_click', label: 'Drive clicks/CTA' },
    { value: 'whatsapp_lead', label: 'WhatsApp leads' },
    { value: 'form_signup', label: 'Form signups' },
    { value: 'awareness', label: 'Brand awareness' },
    { value: 'engagement', label: 'Engagement' },
];

const form = useForm({
    type: 'file',
    name: '',
    file: null,
    url: '',
    parent_asset_id: props.parentAsset?.id ?? null,
    goal_type: null,
});

const handleFileSelect = (event) => {
    const file = event.target.files[0];
    if (file) {
        form.file = file;
        if (!form.name) {
            form.name = file.name.replace(/\.[^/.]+$/, '');
        }
        
        // Create preview
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                filePreview.value = e.target.result;
            };
            reader.readAsDataURL(file);
        } else {
            filePreview.value = null;
        }
    }
};

const handleDrop = (event) => {
    isDragging.value = false;
    const file = event.dataTransfer.files[0];
    if (file) {
        form.file = file;
        if (!form.name) {
            form.name = file.name.replace(/\.[^/.]+$/, '');
        }
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                filePreview.value = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    }
};

const switchToFileUpload = () => {
    uploadType.value = 'file';
    form.type = 'file';
    form.url = '';
};

const switchToUrlUpload = () => {
    uploadType.value = 'url';
    form.type = 'url';
    form.file = null;
    filePreview.value = null;
};

const submit = () => {
    form.post(route('assets.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <AppLayout title="Upload Asset">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Upload Marketing Asset
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 space-y-6">
                        <!-- Revision indicator -->
                        <div v-if="parentAsset" class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                            <p class="text-sm text-blue-800 dark:text-blue-200">
                                Uploading a revision of <strong>{{ parentAsset.name }}</strong>.
                                Score improvements will be tracked automatically.
                            </p>
                        </div>

                        <!-- Upload Type Toggle -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                Upload Method
                            </label>
                            <div class="grid grid-cols-2 gap-4">
                                <button
                                    type="button"
                                    @click="switchToFileUpload"
                                    :class="[
                                        uploadType === 'file'
                                            ? 'bg-indigo-50 border-indigo-500 text-indigo-700'
                                            : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50',
                                        'flex items-center justify-center gap-2 px-4 py-3 border-2 rounded-lg font-medium transition-colors'
                                    ]"
                                >
                                    <PhotoIcon class="h-5 w-5" />
                                    Upload File
                                </button>
                                <button
                                    type="button"
                                    @click="switchToUrlUpload"
                                    :class="[
                                        uploadType === 'url'
                                            ? 'bg-indigo-50 border-indigo-500 text-indigo-700'
                                            : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50',
                                        'flex items-center justify-center gap-2 px-4 py-3 border-2 rounded-lg font-medium transition-colors'
                                    ]"
                                >
                                    <GlobeAltIcon class="h-5 w-5" />
                                    From URL
                                </button>
                            </div>
                        </div>

                        <!-- File Upload -->
                        <div v-if="uploadType === 'file'">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Select File
                            </label>
                            
                            <!-- Drag and Drop Area -->
                            <div
                                @dragover.prevent="isDragging = true"
                                @dragleave="isDragging = false"
                                @drop.prevent="handleDrop"
                                :class="[
                                    isDragging ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300',
                                    'border-2 border-dashed rounded-lg p-8 text-center cursor-pointer hover:border-indigo-400 transition-colors'
                                ]"
                            >
                                <input
                                    type="file"
                                    id="file-upload"
                                    class="hidden"
                                    @change="handleFileSelect"
                                    accept="image/*,.pdf,.html"
                                />
                                
                                <div v-if="!form.file">
                                    <ArrowUpTrayIcon class="mx-auto h-12 w-12 text-gray-400" />
                                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                                        Drag and drop your file here, or
                                        <label for="file-upload" class="text-indigo-600 hover:text-indigo-500 cursor-pointer font-medium">
                                            browse
                                        </label>
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        PNG, JPG, PDF, HTML up to 10MB
                                    </p>
                                </div>
                                
                                <div v-else class="space-y-4">
                                    <img v-if="filePreview" :src="filePreview" alt="Preview" class="mx-auto max-h-48 rounded" />
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        <strong>{{ form.file.name }}</strong>
                                        <p class="text-xs text-gray-500 mt-1">
                                            {{ (form.file.size / 1024 / 1024).toFixed(2) }} MB
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="form.file = null; filePreview = null"
                                        class="text-xs text-red-600 hover:text-red-500"
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                            
                            <p v-if="form.errors.file" class="mt-2 text-sm text-red-600">
                                {{ form.errors.file }}
                            </p>
                        </div>

                        <!-- URL Input -->
                        <div v-if="uploadType === 'url'">
                            <label for="url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Website URL
                            </label>
                            <input
                                id="url"
                                v-model="form.url"
                                type="url"
                                placeholder="https://example.com/landing-page"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100"
                            />
                            <p class="mt-1 text-xs text-gray-500">
                                We'll capture a screenshot of this URL
                            </p>
                            <p v-if="form.errors.url" class="mt-2 text-sm text-red-600">
                                {{ form.errors.url }}
                            </p>
                        </div>

                        <!-- Asset Name -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Asset Name (Optional)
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
                                Asset Goal (Optional)
                            </label>
                            <p class="text-xs text-gray-500 mb-3">What is this asset trying to achieve? This helps tailor AI analysis.</p>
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

                        <!-- Actions -->
                        <div class="flex items-center justify-end gap-4">
                            <a
                                :href="route('assets.index')"
                                class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-900"
                            >
                                Cancel
                            </a>
                            <button
                                type="submit"
                                :disabled="form.processing || (!form.file && !form.url)"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="form.processing">Uploading...</span>
                                <span v-else>Upload Asset</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
