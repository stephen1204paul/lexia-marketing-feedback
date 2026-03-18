<script setup>
import { ref, computed } from 'vue';

const emit = defineEmits(['complete', 'cancel']);

const props = defineProps({
    addCalibrationPoint: Function,
});

const calibrationPoints = [
    { x: 10, y: 10, position: 'top-left' },
    { x: 50, y: 10, position: 'top-center' },
    { x: 90, y: 10, position: 'top-right' },
    { x: 10, y: 50, position: 'middle-left' },
    { x: 50, y: 50, position: 'center' },
    { x: 90, y: 50, position: 'middle-right' },
    { x: 10, y: 90, position: 'bottom-left' },
    { x: 50, y: 90, position: 'bottom-center' },
    { x: 90, y: 90, position: 'bottom-right' },
];

const currentPointIndex = ref(0);
const clicksPerPoint = ref(0);
const requiredClicksPerPoint = 5;

const currentPoint = computed(() => calibrationPoints[currentPointIndex.value]);
const progress = computed(() => ((currentPointIndex.value * requiredClicksPerPoint + clicksPerPoint.value) / (calibrationPoints.length * requiredClicksPerPoint)) * 100);

const handlePointClick = (event) => {
    const rect = event.currentTarget.getBoundingClientRect();
    const x = rect.left + rect.width / 2;
    const y = rect.top + rect.height / 2;
    
    // Record calibration point
    if (props.addCalibrationPoint) {
        props.addCalibrationPoint(x, y);
    }
    
    clicksPerPoint.value++;
    
    if (clicksPerPoint.value >= requiredClicksPerPoint) {
        // Move to next point
        if (currentPointIndex.value < calibrationPoints.length - 1) {
            currentPointIndex.value++;
            clicksPerPoint.value = 0;
        } else {
            // Calibration complete
            emit('complete');
        }
    }
};
</script>

<template>
    <div class="fixed inset-0 bg-white z-50 flex flex-col">
        <!-- Header -->
        <div class="bg-indigo-600 text-white p-4">
            <div class="max-w-4xl mx-auto">
                <h2 class="text-lg font-semibold">Eye Tracking Calibration</h2>
                <p class="text-sm text-indigo-100 mt-1">
                    Click each circle {{ requiredClicksPerPoint }} times while looking directly at it
                </p>
            </div>
        </div>

        <!-- Progress Bar -->
        <div class="bg-gray-100 p-4">
            <div class="max-w-4xl mx-auto">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">
                        Point {{ currentPointIndex + 1 }} of {{ calibrationPoints.length }}
                        ({{ clicksPerPoint }} / {{ requiredClicksPerPoint }} clicks)
                    </span>
                    <span class="text-sm font-medium text-gray-700">{{ Math.round(progress) }}%</span>
                </div>
                <div class="w-full bg-gray-300 rounded-full h-2">
                    <div
                        class="bg-indigo-600 h-2 rounded-full transition-all"
                        :style="{ width: progress + '%' }"
                    ></div>
                </div>
            </div>
        </div>

        <!-- Calibration Area -->
        <div class="flex-1 relative">
            <div
                v-for="(point, index) in calibrationPoints"
                :key="index"
                class="absolute transform -translate-x-1/2 -translate-y-1/2 transition-all duration-300"
                :style="{
                    left: point.x + '%',
                    top: point.y + '%',
                    opacity: index === currentPointIndex ? 1 : 0.3,
                    transform: index === currentPointIndex ? 'translate(-50%, -50%) scale(1)' : 'translate(-50%, -50%) scale(0.5)',
                    pointerEvents: index === currentPointIndex ? 'auto' : 'none',
                }"
            >
                <button
                    @click="handlePointClick"
                    class="relative w-16 h-16 rounded-full bg-indigo-600 hover:bg-indigo-700 transition-colors focus:outline-none focus:ring-4 focus:ring-indigo-300"
                    :class="{ 'animate-pulse': index === currentPointIndex }"
                >
                    <span class="absolute inset-0 flex items-center justify-center text-white font-bold">
                        {{ clicksPerPoint + 1 }}
                    </span>
                    
                    <!-- Ripple effect -->
                    <span
                        v-if="index === currentPointIndex"
                        class="absolute inset-0 rounded-full border-4 border-indigo-600 animate-ping"
                    ></span>
                </button>
            </div>
        </div>

        <!-- Instructions -->
        <div class="bg-gray-50 p-4 border-t border-gray-200">
            <div class="max-w-4xl mx-auto text-center">
                <p class="text-sm text-gray-600">
                    <strong>Important:</strong> Look directly at the circle while clicking it. 
                    Keep your head still and only move your eyes.
                </p>
            </div>
        </div>
    </div>
</template>
