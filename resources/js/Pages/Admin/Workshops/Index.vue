<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    workshops: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});
const summaryWorkshop = ref(null);
const summaryResult = ref(null);
const summaryError = ref('');
const isLoadingSummary = ref(false);
const summaryDetails = ref(null);
const summaryDetailsError = ref('');
const isLoadingSummaryDetails = ref(false);

const statusClass = (status) => ({
    closed: 'bg-zinc-100 text-zinc-700',
    open: 'bg-teal-100 text-teal-800',
    ongoing: 'bg-amber-100 text-amber-800',
    finished: 'bg-indigo-100 text-indigo-800',
}[status || 'closed'] || 'bg-zinc-100 text-zinc-700');

const destroy = (workshop) => {
    deleteForm.delete(route('admin.workshops.destroy', workshop.id));
};

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const openSummary = async (workshop) => {
    if (workshop.status !== 'finished') {
        return;
    }

    summaryWorkshop.value = workshop;
    summaryResult.value = null;
    summaryError.value = '';
    summaryDetails.value = null;
    summaryDetailsError.value = '';
    isLoadingSummary.value = true;

    try {
        const response = await fetch(route('admin.workshops.summary', workshop.id), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'The workshop summary could not be generated.');
        }

        summaryResult.value = data;
    } catch (error) {
        summaryError.value = error.message;
    } finally {
        isLoadingSummary.value = false;
    }
};

const closeSummary = () => {
    summaryWorkshop.value = null;
    summaryResult.value = null;
    summaryError.value = '';
    summaryDetails.value = null;
    summaryDetailsError.value = '';
};

const loadSummaryDetails = async () => {
    if (!summaryWorkshop.value || isLoadingSummaryDetails.value) {
        return;
    }

    if (summaryDetails.value) {
        return;
    }

    isLoadingSummaryDetails.value = true;
    summaryDetailsError.value = '';

    try {
        const response = await fetch(route('admin.workshops.summary-details', summaryWorkshop.value.id), {
            headers: { Accept: 'application/json' },
        });
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'The workshop details could not be loaded.');
        }

        summaryDetails.value = data;
    } catch (error) {
        summaryDetailsError.value = error.message;
    } finally {
        isLoadingSummaryDetails.value = false;
    }
};

const ratingItems = (ratings) => Object.entries(ratings || {}).filter(([, value]) => value !== null && value !== undefined);

const analysis = computed(() => summaryResult.value?.result || {});

const hasAnalysisValue = (value) => {
    if (value === null || value === undefined || value === '') {
        return false;
    }

    if (Array.isArray(value)) {
        return value.some((item) => hasAnalysisValue(item));
    }

    if (typeof value === 'object') {
        return Object.values(value).some((item) => hasAnalysisValue(item));
    }

    return true;
};

const filledAnalysisValue = (value) => {
    if (Array.isArray(value)) {
        return value.filter((item) => hasAnalysisValue(item)).map((item) => filledAnalysisValue(item));
    }

    if (typeof value === 'object' && value !== null) {
        return Object.fromEntries(
            Object.entries(value)
                .filter(([, item]) => hasAnalysisValue(item))
                .map(([key, item]) => [key, filledAnalysisValue(item)])
        );
    }

    return value;
};

const analysisItems = computed(() => {
    if (!analysis.value || Array.isArray(analysis.value) || typeof analysis.value !== 'object') {
        return [];
    }

    return Object.entries(analysis.value)
        .filter(([, value]) => hasAnalysisValue(value))
        .map(([key, value]) => [key, filledAnalysisValue(value)]);
});

const formatAnalysisValue = (value) => {
    if (Array.isArray(value)) {
        return value.join(', ');
    }

    if (typeof value === 'object' && value !== null) {
        return JSON.stringify(value, null, 2);
    }

    return value;
};
</script>

<template>
    <Head title="Workshops" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Workshop planning</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Workshops</h1>
            </div>
            <Link :href="route('admin.workshops.create')" class="inline-flex w-fit items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                Add workshop
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Workshop</th>
                        <th class="px-4 py-3 font-medium">Organization</th>
                        <th class="px-4 py-3 font-medium">Schedule</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Linked data</th>
                        <th class="px-4 py-3 font-medium">Participants</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="workshop in workshops" :key="workshop.id">
                        <td class="max-w-sm px-4 py-3">
                            <Link :href="route('admin.workshops.edit', workshop.id)" class="font-semibold text-zinc-950 transition hover:text-teal-800">
                                {{ workshop.title }}
                            </Link>
                            <p class="mt-1 text-zinc-600">{{ workshop.workshop_location || 'Location not set' }}</p>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ workshop.organization?.name || 'No organization' }}
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            <p>{{ workshop.workshop_date || 'Date not set' }}</p>
                            <p v-if="workshop.starting_time || workshop.ending_time">
                                {{ workshop.starting_time || '--:--' }} - {{ workshop.ending_time || '--:--' }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-medium" :class="statusClass(workshop.status)">
                                {{ workshop.status || 'closed' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            <p>{{ workshop.facilitators_count }} facilitators, {{ workshop.topics_count }} topics</p>
                            <p>{{ workshop.curricula_count }} curricula, {{ workshop.equipment_count }} equipment</p>
                            <p>{{ workshop.badges_count }} badges, {{ workshop.feedback_questions_count }} questions</p>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            <p>{{ workshop.received_feedback_count }} feedback</p>
                            <p>{{ workshop.expected_participants_count || 0 }} expected</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-md border px-2.5 py-1.5 text-xs font-semibold shadow-sm transition"
                                    :class="workshop.status === 'finished' ? 'border-sky-200 bg-sky-50 text-sky-800 hover:border-sky-300 hover:bg-sky-100' : 'cursor-not-allowed border-zinc-200 bg-zinc-50 text-zinc-400'"
                                    :disabled="workshop.status !== 'finished'"
                                    @click="openSummary(workshop)"
                                >
                                    Summary
                                </button>
                                <Link :href="route('admin.workshops.edit', workshop.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                                    Edit
                                </Link>
                                <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroy(workshop)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="workshops.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-zinc-500">
                            No workshops yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="summaryWorkshop" class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 px-4 py-6" @click.self="closeSummary">
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-lg bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-zinc-200 px-5 py-4">
                    <div>
                        <p class="text-sm font-medium text-teal-700">Workshop summary</p>
                        <h2 class="mt-1 text-xl font-semibold text-zinc-950">{{ summaryWorkshop.title }}</h2>
                    </div>
                    <button type="button" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800" aria-label="Close summary" @click="closeSummary">
                        x
                    </button>
                </div>

                <div class="overflow-y-auto px-5 py-4">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-md border border-zinc-200 p-3">
                            <p class="text-xs font-medium uppercase text-zinc-500">Actual participants</p>
                            <p class="mt-1 text-2xl font-semibold text-zinc-950">{{ summaryWorkshop.actual_participants_count || 0 }}</p>
                        </div>
                        <div class="rounded-md border border-zinc-200 p-3">
                            <p class="text-xs font-medium uppercase text-zinc-500">Expected participants</p>
                            <p class="mt-1 text-2xl font-semibold text-zinc-950">{{ summaryWorkshop.expected_participants_count || 0 }}</p>
                        </div>
                        <div class="rounded-md border border-zinc-200 p-3">
                            <p class="text-xs font-medium uppercase text-zinc-500">Received feedback</p>
                            <p class="mt-1 text-2xl font-semibold text-zinc-950">{{ summaryWorkshop.received_feedback_count || 0 }}</p>
                        </div>
                    </div>

                    <div v-if="isLoadingSummary" class="mt-5 rounded-md border border-indigo-100 bg-indigo-50 p-6 text-center">
                        <div class="mx-auto h-12 w-12 animate-spin rounded-full border-4 border-indigo-200 border-t-indigo-700"></div>
                        <h3 class="mt-4 text-base font-semibold text-zinc-950">Analyzing workshop feedback</h3>
                        <p class="mt-1 text-sm text-zinc-600">Participant feedback and facilitator reflections are being summarized.</p>
                    </div>

                    <div v-else-if="summaryError" class="mt-5 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        {{ summaryError }}
                    </div>

                    <div v-else-if="summaryResult" class="mt-5 space-y-4">
                        <div class="rounded-md border border-zinc-200 p-4">
                            <div class="flex flex-wrap gap-3 text-sm text-zinc-600">
                                <span v-if="summaryResult.cached">Loaded saved analysis</span>
                                <span v-else>{{ summaryResult.payload?.sent_items_count || 0 }} text items analyzed</span>
                                <span>{{ summaryResult.payload?.context?.registered_participants_count || 0 }} registered participants</span>
                            </div>
                        </div>

                        <div class="rounded-md border border-zinc-200">
                            <div class="border-b border-zinc-100 px-4 py-3">
                                <h3 class="text-base font-semibold text-zinc-950">NLP evaluation</h3>
                            </div>
                            <div class="divide-y divide-zinc-100">
                                <div v-for="[key, value] in analysisItems" :key="key" class="px-4 py-3">
                                    <p class="text-xs font-semibold uppercase text-zinc-500">{{ key.replaceAll('_', ' ') }}</p>
                                    <pre v-if="typeof value === 'object' && value !== null" class="mt-2 whitespace-pre-wrap rounded-md bg-zinc-50 p-3 text-sm text-zinc-700">{{ formatAnalysisValue(value) }}</pre>
                                    <p v-else class="mt-1 text-sm text-zinc-800">{{ formatAnalysisValue(value) }}</p>
                                </div>
                            </div>
                        </div>

                        <div v-if="summaryDetails" class="space-y-4">
                            <div class="rounded-md border border-zinc-200">
                                <div class="border-b border-zinc-100 px-4 py-3">
                                    <h3 class="text-base font-semibold text-zinc-950">Participant feedback</h3>
                                </div>
                                <div class="divide-y divide-zinc-100">
                                    <div v-for="feedback in summaryDetails.feedback" :key="feedback.id" class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-sm font-medium text-zinc-950">{{ feedback.participant?.username || 'Participant' }}</p>
                                            <div class="flex flex-wrap gap-2 text-xs text-zinc-500">
                                                <span v-for="[key, value] in ratingItems(feedback.ratings)" :key="key" class="rounded-full bg-zinc-100 px-2 py-1">
                                                    {{ key }}: {{ value }}/5
                                                </span>
                                            </div>
                                        </div>
                                        <p v-if="feedback.written_feedback" class="mt-2 text-sm text-zinc-700">{{ feedback.written_feedback }}</p>
                                        <div v-if="feedback.dynamic_answers.length" class="mt-2 space-y-1">
                                            <p v-for="answer in feedback.dynamic_answers" :key="`${feedback.id}-${answer.question}`" class="text-xs text-zinc-600">
                                                <span class="font-medium text-zinc-800">{{ answer.question }}:</span> {{ answer.answer }}
                                            </p>
                                        </div>
                                    </div>
                                    <p v-if="summaryDetails.feedback.length === 0" class="px-4 py-5 text-sm text-zinc-500">
                                        No participant feedback recorded.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-md border border-zinc-200">
                                <div class="border-b border-zinc-100 px-4 py-3">
                                    <h3 class="text-base font-semibold text-zinc-950">Facilitator reflections</h3>
                                </div>
                                <div class="divide-y divide-zinc-100">
                                    <div v-for="reflection in summaryDetails.reflections" :key="reflection.id" class="px-4 py-3">
                                        <p class="text-sm font-medium text-zinc-950">{{ reflection.facilitator?.name || 'Facilitator' }}</p>
                                        <p v-if="reflection.role_in_workshop" class="mt-1 text-xs text-zinc-500">{{ reflection.role_in_workshop }}</p>
                                        <p class="mt-2 text-sm text-zinc-700">{{ reflection.reflection }}</p>
                                    </div>
                                    <p v-if="summaryDetails.reflections.length === 0" class="px-4 py-5 text-sm text-zinc-500">
                                        No facilitator reflections recorded.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div v-if="summaryDetailsError" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                            {{ summaryDetailsError }}
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 border-t border-zinc-200 px-5 py-4">
                    <button
                        type="button"
                        class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 disabled:opacity-50"
                        :disabled="isLoadingSummary || isLoadingSummaryDetails || !!summaryDetails"
                        @click="loadSummaryDetails"
                    >
                        {{ summaryDetails ? 'Details loaded' : (isLoadingSummaryDetails ? 'Loading details...' : 'See details') }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
