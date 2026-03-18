import { GlobeAltIcon, DocumentIcon, PhotoIcon } from '@heroicons/vue/24/outline';

/**
 * Map status strings to Tailwind badge classes.
 * Covers both asset statuses (pending, processing, analyzed, failed)
 * and test statuses (draft, active, paused, completed).
 */
export const getStatusColor = (status) => {
    const colors = {
        pending: 'bg-gray-100 text-gray-700',
        processing: 'bg-blue-100 text-blue-700',
        analyzed: 'bg-green-100 text-green-700',
        failed: 'bg-red-100 text-red-700',
        draft: 'bg-gray-100 text-gray-700',
        active: 'bg-green-100 text-green-700',
        paused: 'bg-yellow-100 text-yellow-700',
        completed: 'bg-indigo-100 text-indigo-700',
    };
    return colors[status] || colors.pending;
};

export const getScoreColor = (score) => {
    if (score == null) return 'text-gray-400';
    if (score < 40) return 'text-red-500';
    if (score <= 70) return 'text-yellow-500';
    return 'text-green-500';
};

export const getScoreRingColor = (score) => {
    if (score == null) return 'stroke-gray-200';
    if (score < 40) return 'stroke-red-500';
    if (score <= 70) return 'stroke-yellow-500';
    return 'stroke-green-500';
};

export const getAssetIcon = (type) => {
    switch (type) {
        case 'url': return GlobeAltIcon;
        case 'pdf': return DocumentIcon;
        default: return PhotoIcon;
    }
};

export const parseModelLabel = (modelKey, availableModels) => {
    if (!modelKey) return null;
    return availableModels?.[modelKey]?.label ?? modelKey.split('/').pop();
};

export const parseProviderLabel = (modelKey, availableModels) => {
    if (!modelKey) return '';
    return availableModels?.[modelKey]?.provider_label ?? modelKey.split('/')[0];
};

export const formatDate = (date) => {
    const d = new Date(date);
    const now = new Date();
    const diffMs = now - d;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    if (diffDays < 7) return `${diffDays}d ago`;
    return d.toLocaleDateString();
};
