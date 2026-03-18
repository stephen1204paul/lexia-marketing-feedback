<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { BeakerIcon, ClockIcon, EyeIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    test: Object,
});

const isStarting = ref(false);

const startTest = async () => {
    isStarting.value = true;
    
    try {
        // Get screen dimensions
        const screenData = {
            screen_width: window.screen.width,
            screen_height: window.screen.height,
        };

        // Start session via API
        const response = await fetch(route('tester.session.start', props.test.share_token), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            body: JSON.stringify(screenData),
        });

        if (response.ok) {
            const data = await response.json();
            // Store session info in localStorage
            localStorage.setItem('test_session_id', data.session_id);
            localStorage.setItem('test_session_token', data.tester_token);
            localStorage.setItem('test_start_time', Date.now().toString());
            
            // Redirect to session page
            router.visit(route('tester.session', props.test.share_token) + '?session_id=' + data.session_id);
        } else {
            const error = await response.json();
            alert('Error: ' + (error.error || 'Could not start session'));
            isStarting.value = false;
        }
    } catch (error) {
        console.error('Error starting session:', error);
        alert('An error occurred. Please try again.');
        isStarting.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <Head :title="test.name" />
        
        <div class="max-w-3xl mx-auto px-4 py-12 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <BeakerIcon class="mx-auto h-12 w-12 text-indigo-600" />
                <h1 class="mt-4 text-3xl font-bold text-gray-900">
                    {{ test.name }}
                </h1>
                <p v-if="test.description" class="mt-2 text-lg text-gray-600">
                    {{ test.description }}
                </p>
            </div>

            <!-- Test Info Card -->
            <div class="bg-white shadow-lg rounded-lg overflow-hidden mb-6">
                <div class="px-6 py-8">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">What You'll Do</h2>
                    <ul class="space-y-3 text-gray-700">
                        <li class="flex items-start">
                            <ClockIcon class="h-6 w-6 text-indigo-600 mr-3 flex-shrink-0" />
                            <div>
                                <strong>Duration:</strong> This test will take approximately 
                                <strong>{{ Math.ceil(test.settings?.duration / 60) || 1 }} minute{{ test.settings?.duration > 60 ? 's' : '' }}</strong>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <EyeIcon class="h-6 w-6 text-indigo-600 mr-3 flex-shrink-0" />
                            <div>
                                <strong>Task:</strong> View a marketing asset naturally and provide your honest feedback through your behavior
                            </div>
                        </li>
                        <li v-if="test.settings?.eye_tracking_required" class="flex items-start">
                            <EyeIcon class="h-6 w-6 text-orange-600 mr-3 flex-shrink-0" />
                            <div>
                                <strong>Camera Required:</strong> This test requires webcam access for eye tracking. 
                                Your camera feed is processed locally and never recorded or stored.
                            </div>
                        </li>
                        <li v-else class="flex items-start">
                            <EyeIcon class="h-6 w-6 text-green-600 mr-3 flex-shrink-0" />
                            <div>
                                <strong>No Camera Required:</strong> This test only tracks your mouse movements and clicks.
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Preview (if available) -->
                <div v-if="test.asset?.url" class="border-t border-gray-200 px-6 py-4 bg-gray-50">
                    <p class="text-sm text-gray-600 mb-2">Preview of what you'll be viewing:</p>
                    <img :src="test.asset.url" :alt="test.asset.name" class="w-full rounded border border-gray-200" />
                </div>

                <!-- Start Button -->
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                    <button
                        @click="startTest"
                        :disabled="isStarting"
                        class="w-full inline-flex justify-center items-center px-6 py-3 bg-indigo-600 border border-transparent rounded-md font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        <span v-if="isStarting">Starting...</span>
                        <span v-else>Start Test</span>
                    </button>
                    <p class="mt-2 text-xs text-center text-gray-500">
                        By starting this test, you agree to have your interaction data collected anonymously
                    </p>
                </div>
            </div>

            <!-- Footer Info -->
            <div class="text-center text-sm text-gray-500">
                <p>This test is part of a user research study.</p>
                <p class="mt-1">Your participation helps improve marketing materials.</p>
            </div>
        </div>
    </div>
</template>
