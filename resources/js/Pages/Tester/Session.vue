<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useMouseTracking } from '@/Composables/useMouseTracking';
import { useEyeTracking } from '@/Composables/useEyeTracking';
import CalibrationScreen from '@/Components/Tracking/CalibrationScreen.vue';
import PdfViewer from '@/Components/PdfViewer.vue';

const props = defineProps({
    test: Object,
    sessionId: Number,
    shareToken: String,
});

const { isTracking: isMouseTracking, startTracking: startMouseTracking, stopTracking: stopMouseTracking, getBatch: getMouseBatch } = useMouseTracking({
    batchSize: 100,
    batchInterval: 500,
});

const eyeTrackingRequired = computed(() => props.test.settings?.eye_tracking_required || false);
const {
    isCalibrated,
    isTracking: isEyeTracking,
    initialize: initializeEyeTracking,
    startCalibration,
    addCalibrationPoint,
    completeCalibration,
    startTracking: startEyeTracking,
    stopTracking: stopEyeTracking,
    getBatch: getEyeBatch
} = useEyeTracking({
    batchSize: 100,
    batchInterval: 500,
    enabled: eyeTrackingRequired.value,
});

const isInitializing = ref(false);
const initError = ref(null);
const showCalibration = ref(false);
const isRecording = ref(false);
const timeRemaining = ref(props.test.settings?.duration || 60);
const isComplete = ref(false);
const uploadInterval = ref(null);
const countdownTimer = ref(null);
const isTracking = computed(() => isMouseTracking.value || isEyeTracking.value);

// Progress percentage
const progress = computed(() => {
    const duration = props.test.settings?.duration || 60;
    return ((duration - timeRemaining.value) / duration) * 100;
});

// Upload events to server
const uploadEvents = async () => {
    const mouseBatch = await getMouseBatch();
    const eyeBatch = eyeTrackingRequired.value ? await getEyeBatch() : [];
    
    const allEvents = [
        ...(mouseBatch || []).map(e => ({ ...e, tracking_type: 'mouse' })),
        ...(eyeBatch || []).map(e => ({ ...e, tracking_type: 'eye' })),
    ];
    
    if (allEvents.length === 0) return;

    try {
        await fetch(route('tester.events.store', props.shareToken), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            body: JSON.stringify({
                session_id: props.sessionId,
                events: allEvents,
            }),
        });
    } catch (error) {
        console.error('Failed to upload events:', error);
    }
};

// Complete session
const completeSession = async () => {
    // Stop tracking and upload remaining events
    await stopMouseTracking();
    if (eyeTrackingRequired.value) {
        await stopEyeTracking();
    }
    await uploadEvents();

    // Mark session as complete
    try {
        await fetch(route('tester.session.complete', props.shareToken), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            body: JSON.stringify({
                session_id: props.sessionId,
                duration_ms: (props.test.settings?.duration || 60) * 1000,
            }),
        });

        isComplete.value = true;
    } catch (error) {
        console.error('Failed to complete session:', error);
    }
};

// Countdown timer
const startCountdown = () => {
    isRecording.value = true;
    countdownTimer.value = setInterval(() => {
        timeRemaining.value--;

        if (timeRemaining.value <= 0) {
            clearInterval(countdownTimer.value);
            countdownTimer.value = null;
            completeSession();
        }
    }, 1000);
};

// Fall back to mouse-only tracking when eye tracking fails
const fallbackToMouseOnly = () => {
    initError.value = null;
    startMouseTracking();
    startCountdown();
    uploadInterval.value = setInterval(uploadEvents, 2000);
};

// Handle calibration completion
const handleCalibrationComplete = () => {
    completeCalibration();
    showCalibration.value = false;
    
    // Start tracking
    startMouseTracking();
    startEyeTracking();
    startCountdown();
    
    // Set up periodic upload
    uploadInterval.value = setInterval(uploadEvents, 2000);
};

// Start session
onMounted(async () => {
    if (eyeTrackingRequired.value) {
        isInitializing.value = true;
        try {
            await initializeEyeTracking();
            await startCalibration();
            isInitializing.value = false;
            showCalibration.value = true;
        } catch (error) {
            console.error('Eye tracking initialization failed:', error);
            isInitializing.value = false;
            initError.value = error.message || 'Failed to initialize eye tracking';
        }
    } else {
        startMouseTracking();
        startCountdown();
        uploadInterval.value = setInterval(uploadEvents, 2000);
    }
});

onUnmounted(() => {
    if (countdownTimer.value) {
        clearInterval(countdownTimer.value);
    }
    if (uploadInterval.value) {
        clearInterval(uploadInterval.value);
    }
});
</script>

<template>
    <div class="min-h-screen bg-white">
        <Head :title="`Testing: ${test.name}`" />
        
        <!-- Calibration Screen -->
        <CalibrationScreen
            v-if="showCalibration"
            :addCalibrationPoint="addCalibrationPoint"
            @complete="handleCalibrationComplete"
        />
        
        <!-- Initializing State -->
        <div v-if="isInitializing" class="min-h-screen flex items-center justify-center p-4">
            <div class="text-center">
                <div class="mb-6">
                    <svg class="animate-spin mx-auto h-12 w-12 text-indigo-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-900 mb-2">Initializing Eye Tracking...</h2>
                <p class="text-gray-600">Please allow camera access when prompted.</p>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="initError" class="min-h-screen flex items-center justify-center p-4">
            <div class="text-center max-w-md">
                <div class="mb-6">
                    <svg class="mx-auto h-16 w-16 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-900 mb-2">Eye Tracking Unavailable</h2>
                <p class="text-gray-600 mb-6">{{ initError }}</p>
                <p class="text-sm text-gray-500 mb-6">You can continue with mouse tracking only, or try again.</p>
                <div class="flex gap-3 justify-center">
                    <button
                        @click="fallbackToMouseOnly"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700"
                    >
                        Continue with Mouse Only
                    </button>
                    <button
                        @click="router.reload()"
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50"
                    >
                        Try Again
                    </button>
                </div>
            </div>
        </div>

        <!-- Progress bar -->
        <div v-else-if="isRecording && !isComplete" class="fixed top-0 left-0 right-0 z-50 bg-white border-b border-gray-200 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 py-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Recording in progress...</span>
                    <span class="text-sm font-medium text-gray-900">{{ Math.floor(timeRemaining / 60) }}:{{ String(timeRemaining % 60).padStart(2, '0') }}</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div
                        class="bg-indigo-600 h-2 rounded-full transition-all duration-1000"
                        :style="{ width: progress + '%' }"
                    ></div>
                </div>
            </div>
        </div>

        <!-- Asset Display -->
        <div v-if="isRecording && !isComplete" class="pt-20 min-h-screen flex items-center justify-center p-4">
            <div class="w-full max-w-6xl">
                <PdfViewer
                    v-if="test.asset?.type === 'pdf' && test.asset?.url"
                    :url="test.asset.url"
                    :interactive="true"
                />
                <img
                    v-else-if="test.asset?.url"
                    :src="test.asset.url"
                    :alt="test.asset.name"
                    class="w-full rounded-lg shadow-lg"
                />
                <div v-else class="bg-gray-100 rounded-lg p-12 text-center">
                    <p class="text-gray-500">Asset loading...</p>
                </div>
            </div>
        </div>

        <!-- Completion Message -->
        <div v-if="isComplete" class="min-h-screen flex items-center justify-center p-4">
            <div class="text-center">
                <div class="mb-6">
                    <svg class="mx-auto h-16 w-16 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Test Complete!</h2>
                <p class="text-gray-600 mb-6">Thank you for your participation.</p>
                <p class="text-sm text-gray-500">Your feedback has been recorded successfully.</p>
                <div class="mt-8">
                    <a
                        href="/"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700"
                    >
                        Close
                    </a>
                </div>
            </div>
        </div>

        <!-- Tracking indicator -->
        <div v-if="isTracking && !isComplete" class="fixed bottom-4 right-4 bg-red-500 text-white px-3 py-2 rounded-full text-xs font-medium flex items-center gap-2 shadow-lg">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
            </span>
            Recording
        </div>
    </div>
</template>
