import { ref, onUnmounted } from 'vue';
import { normalizeCoordinates, getTimestamp as getRelativeTimestamp } from '@/Composables/useTrackingUtils';

export function useEyeTracking(options = {}) {
    const {
        batchSize = 100,
        batchInterval = 500,
        enabled = true,
    } = options;

    const isInitialized = ref(false);
    const isCalibrated = ref(false);
    const isTracking = ref(false);
    const calibrationAccuracy = ref(0);
    const events = ref([]);

    let webgazer = null;
    let batchTimer = null;
    let sessionStartTime = Date.now();

    const getTimestamp = () => getRelativeTimestamp(sessionStartTime);

    /**
     * Initialize WebGazer with timeout
     */
    const initialize = async () => {
        if (!enabled || isInitialized.value) return;

        // Dynamically import webgazer
        const WebGazer = await import('webgazer');
        webgazer = WebGazer.default;

        // Configure and start WebGazer with a timeout
        const timeoutMs = 15000;
        const beginPromise = webgazer
            .setRegression('ridge')
            .setTracker('TFFacemesh')
            .saveDataAcrossSessions(false)
            .begin();

        const timeoutPromise = new Promise((_, reject) =>
            setTimeout(() => reject(new Error('Camera access timed out. Please ensure your webcam is connected and camera permissions are allowed.')), timeoutMs)
        );

        try {
            await Promise.race([beginPromise, timeoutPromise]);
        } catch (error) {
            // Clean up partial initialization
            try { webgazer.end(); } catch { /* ignore */ }
            webgazer = null;
            throw error;
        }

        // Hide video preview
        webgazer.showVideoPreview(false);
        webgazer.showPredictionPoints(false);

        isInitialized.value = true;
    };

    /**
     * Start calibration
     */
    const startCalibration = async () => {
        if (!isInitialized.value) {
            await initialize();
        }

        webgazer.resume();
        return true;
    };

    /**
     * Add calibration point
     */
    const addCalibrationPoint = (x, y) => {
        if (!webgazer) return;
        
        // Record click position for calibration
        webgazer.recordScreenPosition(x, y, 'click');
    };

    /**
     * Complete calibration
     */
    const completeCalibration = () => {
        isCalibrated.value = true;
        
        // Estimate accuracy (simplified - in production, would test with known points)
        calibrationAccuracy.value = 0.75; // Placeholder
        
        return calibrationAccuracy.value;
    };

    /**
     * Start tracking
     */
    const startTracking = () => {
        if (!isCalibrated.value || !webgazer) return;

        isTracking.value = true;
        sessionStartTime = Date.now();
        events.value = [];

        // Set up gaze listener
        webgazer.setGazeListener((data, timestamp) => {
            if (!isTracking.value || !data) return;

            const normalized = normalizeCoordinates(data.x, data.y);

            // WebGazer doesn't provide a confidence score directly.
            // Derive confidence from whether eye features were detected
            // and whether coordinates are within the viewport.
            let confidence = 0.5;
            if (data.eyeFeatures) {
                confidence = 0.8;
            }
            if (normalized.x >= 0 && normalized.x <= 1 && normalized.y >= 0 && normalized.y <= 1) {
                confidence = Math.min(confidence + 0.1, 1.0);
            } else {
                confidence = 0.2;
            }

            events.value.push({
                type: 'gaze',
                x: Math.max(0, Math.min(1, normalized.x)),
                y: Math.max(0, Math.min(1, normalized.y)),
                timestamp: getTimestamp(),
                confidence,
            });

            // Auto-batch if needed
            if (events.value.length >= batchSize) {
                sendBatch();
            }
        });

        webgazer.resume();
    };

    /**
     * Stop tracking
     */
    const stopTracking = async () => {
        isTracking.value = false;

        if (batchTimer) {
            clearInterval(batchTimer);
            batchTimer = null;
        }

        if (webgazer) {
            webgazer.pause();
        }

        // Send remaining events
        const finalBatch = await sendBatch();
        return finalBatch;
    };

    /**
     * Send batched events
     */
    const sendBatch = async () => {
        if (events.value.length === 0) return;

        const batch = [...events.value];
        events.value = [];
        
        return batch;
    };

    /**
     * Get current batch
     */
    const getBatch = () => {
        return sendBatch();
    };

    /**
     * Cleanup
     */
    const cleanup = () => {
        if (webgazer) {
            webgazer.end();
            webgazer = null;
        }
        
        isInitialized.value = false;
        isCalibrated.value = false;
        isTracking.value = false;
    };

    // Auto-cleanup on unmount
    onUnmounted(() => {
        cleanup();
    });

    return {
        isInitialized,
        isCalibrated,
        isTracking,
        calibrationAccuracy,
        events,
        initialize,
        startCalibration,
        addCalibrationPoint,
        completeCalibration,
        startTracking,
        stopTracking,
        getBatch,
        cleanup,
    };
}
