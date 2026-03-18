<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import * as pdfjsLib from 'pdfjs-dist';
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/outline';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
    'pdfjs-dist/build/pdf.worker.mjs',
    import.meta.url
).toString();

const props = defineProps({
    url: {
        type: String,
        required: true,
    },
    interactive: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['loaded', 'page-change']);

const canvasRef = ref(null);
const containerRef = ref(null);
const currentPage = ref(1);
const totalPages = ref(0);
const loading = ref(true);
const error = ref(null);
let pdfDoc = null;

const renderPage = async (pageNum) => {
    if (!pdfDoc || !canvasRef.value) return;

    try {
        const page = await pdfDoc.getPage(pageNum);
        const canvas = canvasRef.value;
        const ctx = canvas.getContext('2d');

        // Scale to fit container width
        const containerWidth = containerRef.value?.clientWidth || 800;
        const viewport = page.getViewport({ scale: 1 });
        const scale = containerWidth / viewport.width;
        const scaledViewport = page.getViewport({ scale });

        canvas.width = scaledViewport.width;
        canvas.height = scaledViewport.height;

        await page.render({
            canvasContext: ctx,
            viewport: scaledViewport,
        }).promise;

        emit('loaded', { width: canvas.width, height: canvas.height });
    } catch (e) {
        console.error('PDF render error:', e);
    }
};

const loadPdf = async () => {
    loading.value = true;
    error.value = null;

    try {
        pdfDoc = await pdfjsLib.getDocument(props.url).promise;
        totalPages.value = pdfDoc.numPages;
        currentPage.value = 1;
        await renderPage(1);
        loading.value = false;
    } catch (e) {
        error.value = 'Failed to load PDF';
        loading.value = false;
        console.error('PDF load error:', e);
    }
};

const prevPage = () => {
    if (currentPage.value > 1) {
        currentPage.value--;
        renderPage(currentPage.value);
        emit('page-change', currentPage.value);
    }
};

const nextPage = () => {
    if (currentPage.value < totalPages.value) {
        currentPage.value++;
        renderPage(currentPage.value);
        emit('page-change', currentPage.value);
    }
};

watch(() => props.url, () => {
    loadPdf();
});

onMounted(() => {
    loadPdf();
});

// Handle resize
let resizeTimeout;
const handleResize = () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        if (pdfDoc) renderPage(currentPage.value);
    }, 250);
};

onMounted(() => window.addEventListener('resize', handleResize));
onUnmounted(() => window.removeEventListener('resize', handleResize));
</script>

<template>
    <div ref="containerRef" class="w-full">
        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-12 bg-gray-100 dark:bg-gray-700 rounded-md">
            <div class="text-center">
                <svg class="animate-spin mx-auto h-8 w-8 text-indigo-600 mb-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                </svg>
                <p class="text-sm text-gray-500">Loading PDF...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="flex items-center justify-center py-12 bg-gray-100 dark:bg-gray-700 rounded-md">
            <p class="text-sm text-red-500">{{ error }}</p>
        </div>

        <!-- PDF Canvas -->
        <div v-show="!loading && !error">
            <canvas ref="canvasRef" class="w-full rounded-md" />

            <!-- Page navigation -->
            <div v-if="interactive && totalPages > 1" class="flex items-center justify-center gap-4 mt-3">
                <button
                    @click="prevPage"
                    :disabled="currentPage <= 1"
                    class="inline-flex items-center px-2 py-1 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-800 disabled:opacity-30"
                >
                    <ChevronLeftIcon class="h-5 w-5" />
                </button>
                <span class="text-sm text-gray-600 dark:text-gray-400">
                    Page {{ currentPage }} of {{ totalPages }}
                </span>
                <button
                    @click="nextPage"
                    :disabled="currentPage >= totalPages"
                    class="inline-flex items-center px-2 py-1 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-800 disabled:opacity-30"
                >
                    <ChevronRightIcon class="h-5 w-5" />
                </button>
            </div>
        </div>
    </div>
</template>
