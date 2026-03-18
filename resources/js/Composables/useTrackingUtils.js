/**
 * Normalize coordinates to 0-1 range based on viewport
 */
export const normalizeCoordinates = (x, y) => {
    return {
        x: x / window.innerWidth,
        y: y / window.innerHeight,
    };
};

/**
 * Get relative timestamp from session start
 */
export const getTimestamp = (sessionStartTime) => {
    return Date.now() - sessionStartTime;
};
