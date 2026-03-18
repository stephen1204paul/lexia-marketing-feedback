<script setup>
import { computed } from 'vue';
import { getScoreColor } from '@/Composables/useFormatters';

const props = defineProps({
    metrics: Object,
    goalType: String,
    goalEffectiveness: {
        type: Object,
        default: null,
    },
});

const goalLabels = {
    cta_click: 'CTA Click',
    whatsapp_lead: 'WhatsApp Lead',
    form_signup: 'Form Signup',
    awareness: 'Brand Awareness',
    engagement: 'Engagement',
};

const goalLabel = computed(() => goalLabels[props.goalType] || props.goalType);

const ctrPercent = computed(() => Math.round((props.metrics?.click_through_rate ?? 0) * 100));
const attentionPercent = computed(() => Math.round((props.metrics?.attention_rate ?? 0) * 100));

const ttff = computed(() => {
    const val = props.metrics?.time_to_first_fixation;
    if (val === null || val === undefined) return 'N/A';
    return (val / 1000).toFixed(1) + 's';
});

const insideDuration = computed(() => Math.round(props.metrics?.fixation_durations?.inside ?? 0));
const outsideDuration = computed(() => Math.round(props.metrics?.fixation_durations?.outside ?? 0));

const scoreColor = computed(() => getScoreColor(props.metrics?.goal_score ?? 0));
</script>

<template>
    <div v-if="metrics" class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Goal Achievement</h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300">
                {{ goalLabel }}
            </span>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <!-- Goal Score -->
            <div class="text-center">
                <div class="text-3xl font-bold" :class="scoreColor">{{ metrics.goal_score }}</div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Goal Score</p>
            </div>

            <!-- Click-through Rate -->
            <div class="text-center">
                <div class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ ctrPercent }}%</div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Click-through</p>
            </div>

            <!-- Attention Rate -->
            <div class="text-center">
                <div class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ attentionPercent }}%</div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Attention Rate</p>
            </div>

            <!-- Time to First Fixation -->
            <div class="text-center">
                <div class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ ttff }}</div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Time to Fixation</p>
            </div>

            <!-- Fixation Duration -->
            <div class="text-center">
                <div class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ insideDuration }}ms</div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Avg Fixation (goal)</p>
                <p class="text-xs text-gray-400 dark:text-gray-500">vs {{ outsideDuration }}ms outside</p>
            </div>
        </div>

        <!-- AI Goal Effectiveness -->
        <div v-if="goalEffectiveness" class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
            <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">AI Goal Effectiveness Analysis</h4>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div v-if="goalEffectiveness.strengths?.length">
                    <p class="font-medium text-green-700 dark:text-green-400 mb-1">Strengths</p>
                    <ul class="space-y-1">
                        <li v-for="s in goalEffectiveness.strengths" :key="s" class="text-gray-600 dark:text-gray-400">{{ s }}</li>
                    </ul>
                </div>
                <div v-if="goalEffectiveness.weaknesses?.length">
                    <p class="font-medium text-red-700 dark:text-red-400 mb-1">Weaknesses</p>
                    <ul class="space-y-1">
                        <li v-for="w in goalEffectiveness.weaknesses" :key="w" class="text-gray-600 dark:text-gray-400">{{ w }}</li>
                    </ul>
                </div>
                <div v-if="goalEffectiveness.recommendations?.length">
                    <p class="font-medium text-indigo-700 dark:text-indigo-400 mb-1">Recommendations</p>
                    <ul class="space-y-1">
                        <li v-for="r in goalEffectiveness.recommendations" :key="r" class="text-gray-600 dark:text-gray-400">{{ r }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
