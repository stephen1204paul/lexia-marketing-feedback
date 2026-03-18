import { ref, onMounted, onUnmounted } from 'vue';
import { normalizeCoordinates, getTimestamp as getRelativeTimestamp } from '@/Composables/useTrackingUtils';

export function useMouseTracking(options = {}) {
    const {
        batchSize = 100,          // Send events in batches of 100
        batchInterval = 500,       // Or every 500ms
        throttleInterval = 16,     // Throttle mousemove to ~60fps
        enabled = true,
    } = options;

    const isTracking = ref(false);
    const events = ref([]);
    let lastMouseMoveTime = 0;
    let sessionStartTime = Date.now();

    const getTimestamp = () => getRelativeTimestamp(sessionStartTime);

    /**
     * Add event to batch
     */
    const addEvent = (type, x, y, additionalData = {}) => {
        const normalized = normalizeCoordinates(x, y);
        
        events.value.push({
            type,
            x: normalized.x,
            y: normalized.y,
            timestamp: getTimestamp(),
            ...additionalData,
        });

        // Check if we should send batch
        if (events.value.length >= batchSize) {
            sendBatch();
        }
    };

    /**
     * Mouse move handler (throttled)
     */
    const handleMouseMove = (e) => {
        if (!isTracking.value) return;

        const now = Date.now();
        if (now - lastMouseMoveTime < throttleInterval) return;
        
        lastMouseMoveTime = now;
        addEvent('move', e.clientX, e.clientY);
    };

    /**
     * Mouse click handler
     */
    const handleClick = (e) => {
        if (!isTracking.value) return;
        
        addEvent('click', e.clientX, e.clientY, {
            button: e.button,
            target: e.target.tagName.toLowerCase(),
        });
    };

    /**
     * Scroll handler
     */
    const handleScroll = () => {
        if (!isTracking.value) return;
        
        const scrollDepth = window.scrollY / (document.documentElement.scrollHeight - window.innerHeight);
        
        addEvent('scroll', window.scrollX, window.scrollY, {
            scroll_depth: Math.min(Math.max(scrollDepth, 0), 1),
            viewport_height: window.innerHeight,
        });
    };

    /**
     * Send batched events to server
     */
    const sendBatch = async () => {
        if (events.value.length === 0) return;

        const batch = [...events.value];
        events.value = [];

        // Return promise for tracking upload
        return batch;
    };

    /**
     * Start tracking
     */
    const startTracking = () => {
        if (!enabled) return;

        isTracking.value = true;
        sessionStartTime = Date.now();
        events.value = [];

        // Add event listeners
        document.addEventListener('mousemove', handleMouseMove);
        document.addEventListener('click', handleClick);
        window.addEventListener('scroll', handleScroll);
    };

    /**
     * Stop tracking
     */
    const stopTracking = async () => {
        isTracking.value = false;

        // Remove event listeners
        document.removeEventListener('mousemove', handleMouseMove);
        document.removeEventListener('click', handleClick);
        window.removeEventListener('scroll', handleScroll);

        // Send any remaining events
        const finalBatch = await sendBatch();
        return finalBatch;
    };

    /**
     * Get current batch of events (for manual sending)
     */
    const getBatch = () => {
        return sendBatch();
    };

    // Cleanup on unmount
    onUnmounted(() => {
        if (isTracking.value) {
            stopTracking();
        }
    });

    return {
        isTracking,
        events,
        startTracking,
        stopTracking,
        getBatch,
    };
}
