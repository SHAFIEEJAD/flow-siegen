<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    reports: {
        type: Object,
        required: true,
    },
});

const tabs = [
    { key: 'facilitators', label: 'Facilitators' },
    { key: 'topics', label: 'Topics' },
    { key: 'curricula', label: 'Curricula' },
];

const activeTab = ref('facilitators');
const reportRows = ref(JSON.parse(JSON.stringify(props.reports)));
const selectedReportSubject = ref(null);
const selectedReportType = ref('');
const selectedSummary = ref(null);
const summaryError = ref('');
const summaryLoadingWorkshopId = ref(null);

const formatRating = (value) => value === null || value === undefined ? 'No ratings' : `${value}/5`;
const formatPercent = (value) => value === null || value === undefined ? 'No attempts' : `${value}%`;
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const canGenerateWorkshopSummary = (workshop) => workshop.status === 'finished' || workshop.summary_saved;
const allWorkshopSummariesSaved = (subject) => subject?.workshops?.length > 0
    && subject.workshops.every((workshop) => workshop.summary_saved);

const subjectLabel = (subject) => subject?.name || subject?.title || 'Report item';
const subjectTypeLabel = () => ({
    facilitator: 'Facilitator',
    topic: 'Topic',
    curriculum: 'Curriculum',
}[selectedReportType.value] || 'Report');

const openReportSummary = (subject, type) => {
    selectedReportSubject.value = subject;
    selectedReportType.value = type;
    selectedSummary.value = null;
    summaryError.value = '';
};

const closeReportSummary = () => {
    selectedReportSubject.value = null;
    selectedReportType.value = '';
    selectedSummary.value = null;
    summaryError.value = '';
    summaryLoadingWorkshopId.value = null;
};

const summaryButtonLabel = (workshop) => {
    if (summaryLoadingWorkshopId.value === workshop.id) {
        return workshop.summary_saved ? 'Loading...' : 'Generating...';
    }

    if (workshop.summary_saved) {
        return 'Read Summary';
    }

    return workshop.status === 'finished' ? 'Generate Summary' : 'Not finished';
};

const entitySummaryLabel = (subject) => {
    if (summaryLoadingWorkshopId.value === 'subject') {
        return subject.summary_saved ? 'Loading overall summary...' : 'Generating overall summary...';
    }

    return subject.summary_saved ? 'Read Overall Summary' : 'Generate Overall Summary';
};

const entitySummaryClass = (subject) => {
    if (!allWorkshopSummariesSaved(subject)) {
        return 'cursor-not-allowed bg-zinc-100 text-zinc-400';
    }

    return subject.summary_saved
        ? 'bg-teal-700 text-white hover:bg-teal-800'
        : 'bg-red-700 text-white hover:bg-red-800';
};

const entitySummaryRoute = () => ({
    facilitator: 'admin.reports.facilitators.summary',
    topic: 'admin.reports.topics.summary',
    curriculum: 'admin.reports.curricula.summary',
}[selectedReportType.value]);

const summaryButtonClass = (workshop) => {
    if (!canGenerateWorkshopSummary(workshop)) {
        return 'cursor-not-allowed bg-zinc-100 text-zinc-400';
    }

    return workshop.summary_saved
        ? 'bg-teal-700 text-white hover:bg-teal-800'
        : 'bg-red-700 text-white hover:bg-red-800';
};

const requestWorkshopSummary = async (workshop) => {
    if (!canGenerateWorkshopSummary(workshop) || summaryLoadingWorkshopId.value) {
        return;
    }

    summaryLoadingWorkshopId.value = workshop.id;
    summaryError.value = '';
    selectedSummary.value = null;

    try {
        const response = await fetch(route('admin.workshops.summary', workshop.id), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({
                force: !workshop.summary_saved,
            }),
        });
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'The workshop summary could not be loaded.');
        }

        workshop.summary_saved = true;
        selectedReportSubject.value.summary_saved = false;
        selectedSummary.value = {
            title: workshop.title,
            data,
        };
    } catch (error) {
        summaryError.value = error.message;
    } finally {
        summaryLoadingWorkshopId.value = null;
    }
};

const requestEntitySummary = async () => {
    if (!selectedReportSubject.value || !allWorkshopSummariesSaved(selectedReportSubject.value) || summaryLoadingWorkshopId.value) {
        return;
    }

    summaryLoadingWorkshopId.value = 'subject';
    summaryError.value = '';
    selectedSummary.value = null;

    try {
        const routeName = entitySummaryRoute();

        if (!routeName) {
            throw new Error('This report summary type is not supported.');
        }

        const response = await fetch(route(routeName, selectedReportSubject.value.id), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({
                force: !selectedReportSubject.value.summary_saved,
            }),
        });
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'The report summary could not be loaded.');
        }

        selectedReportSubject.value.summary_saved = true;
        selectedSummary.value = {
            title: `${subjectLabel(selectedReportSubject.value)} overall evaluation`,
            data,
        };
    } catch (error) {
        summaryError.value = error.message;
    } finally {
        summaryLoadingWorkshopId.value = null;
    }
};

const formatSummaryValue = (value) => {
    if (Array.isArray(value)) {
        return value.join(', ');
    }

    if (typeof value === 'object' && value !== null) {
        return JSON.stringify(value, null, 2);
    }

    return value;
};

const hasSummaryValue = (value) => {
    if (value === null || value === undefined || value === '') {
        return false;
    }

    if (Array.isArray(value)) {
        return value.some((item) => hasSummaryValue(item));
    }

    if (typeof value === 'object') {
        return Object.values(value).some((item) => hasSummaryValue(item));
    }

    return true;
};

const filledSummaryValue = (value) => {
    if (Array.isArray(value)) {
        return value.filter((item) => hasSummaryValue(item)).map((item) => filledSummaryValue(item));
    }

    if (typeof value === 'object' && value !== null) {
        return Object.fromEntries(
            Object.entries(value)
                .filter(([, item]) => hasSummaryValue(item))
                .map(([key, item]) => [key, filledSummaryValue(item)])
        );
    }

    return value;
};

const summaryItems = (summary) => {
    const result = summary?.data?.result || {};

    if (!result || Array.isArray(result) || typeof result !== 'object') {
        return [];
    }

    return Object.entries(result)
        .filter(([, value]) => hasSummaryValue(value))
        .map(([key, value]) => [key, filledSummaryValue(value)]);
};
</script>

<template>
    <Head title="Reports" />

    <section class="space-y-6">
        <div>
            <p class="text-sm font-medium text-teal-700">Admin</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Reports and statistics</h1>
        </div>

        <div class="text-center">
            <nav class="flex justify-center overflow-x-auto" aria-label="Report sections">
                <div class="inline-flex gap-2 rounded-lg border border-zinc-200 bg-white p-1">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        class="whitespace-nowrap rounded-md px-4 py-2 text-sm font-medium transition"
                        :class="activeTab === tab.key
                            ? 'bg-teal-700 text-white shadow-sm'
                            : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950'"
                        @click="activeTab = tab.key"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </nav>
        </div>

        <div v-if="activeTab === 'facilitators'" class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <div class="border-b border-zinc-200 px-5 py-4">
                <h2 class="text-lg font-semibold text-zinc-950">Facilitator performance</h2>
                <p class="mt-1 text-sm text-zinc-500">Workshop load, participant ratings, and feedback coverage by facilitator.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Facilitator</th>
                            <th class="px-4 py-3 font-medium">Workshops</th>
                            <th class="px-4 py-3 font-medium">Finished</th>
                            <th class="px-4 py-3 font-medium">Feedback</th>
                            <th class="px-4 py-3 font-medium">Facilitator rating</th>
                            <th class="px-4 py-3 font-medium">Workshop rating</th>
                            <th class="px-4 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr v-for="facilitator in reportRows.facilitators" :key="facilitator.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-zinc-950">{{ facilitator.name }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ facilitator.email }}</p>
                            </td>
                            <td class="px-4 py-3 text-zinc-700">{{ facilitator.workshops_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ facilitator.finished_workshops_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ facilitator.feedback_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ formatRating(facilitator.facilitator_rating) }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ formatRating(facilitator.workshop_rating) }}</td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100" @click="openReportSummary(facilitator, 'facilitator')">
                                    Summary
                                </button>
                            </td>
                        </tr>
                        <tr v-if="reportRows.facilitators.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-zinc-500">No facilitators yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="activeTab === 'topics'" class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <div class="border-b border-zinc-200 px-5 py-4">
                <h2 class="text-lg font-semibold text-zinc-950">Topic coverage</h2>
                <p class="mt-1 text-sm text-zinc-500">Workshop usage, curriculum coverage, facilitator coverage, and feedback performance by topic.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Topic</th>
                            <th class="px-4 py-3 font-medium">Workshops</th>
                            <th class="px-4 py-3 font-medium">Finished</th>
                            <th class="px-4 py-3 font-medium">Participants</th>
                            <th class="px-4 py-3 font-medium">Feedback</th>
                            <th class="px-4 py-3 font-medium">Curricula</th>
                            <th class="px-4 py-3 font-medium">Facilitators</th>
                            <th class="px-4 py-3 font-medium">Workshop rating</th>
                            <th class="px-4 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr v-for="topic in reportRows.topics" :key="topic.id">
                            <td class="px-4 py-3 font-medium text-zinc-950">{{ topic.title }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ topic.workshops_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ topic.finished_workshops_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ topic.participants_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ topic.feedback_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ topic.curricula_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ topic.facilitators_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ formatRating(topic.workshop_rating) }}</td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100" @click="openReportSummary(topic, 'topic')">
                                    Summary
                                </button>
                            </td>
                        </tr>
                        <tr v-if="reportRows.topics.length === 0">
                            <td colspan="9" class="px-4 py-8 text-center text-zinc-500">No topics yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="activeTab === 'curricula'" class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <div class="border-b border-zinc-200 px-5 py-4">
                <h2 class="text-lg font-semibold text-zinc-950">Curriculum impact</h2>
                <p class="mt-1 text-sm text-zinc-500">Workshop usage, feedback ratings, and quiz performance by curriculum version.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Curriculum</th>
                            <th class="px-4 py-3 font-medium">Topics</th>
                            <th class="px-4 py-3 font-medium">Workshops</th>
                            <th class="px-4 py-3 font-medium">Finished</th>
                            <th class="px-4 py-3 font-medium">Feedback</th>
                            <th class="px-4 py-3 font-medium">Workshop rating</th>
                            <th class="px-4 py-3 font-medium">Quizzes</th>
                            <th class="px-4 py-3 font-medium">Quiz attempts</th>
                            <th class="px-4 py-3 font-medium">Avg. quiz score</th>
                            <th class="px-4 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr v-for="curriculum in reportRows.curricula" :key="curriculum.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-zinc-950">{{ curriculum.title }}</p>
                                <p class="mt-1 text-xs text-zinc-500">v{{ curriculum.version }}</p>
                            </td>
                            <td class="max-w-xs px-4 py-3 text-zinc-700">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="topic in curriculum.topics" :key="topic" class="rounded-full bg-zinc-100 px-2 py-1 text-xs text-zinc-700">
                                        {{ topic }}
                                    </span>
                                    <span v-if="curriculum.topics.length === 0" class="text-zinc-500">No topics</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-zinc-700">{{ curriculum.workshops_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ curriculum.finished_workshops_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ curriculum.feedback_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ formatRating(curriculum.workshop_rating) }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ curriculum.quizzes_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ curriculum.quiz_attempts_count }}</td>
                            <td class="px-4 py-3 text-zinc-700">{{ formatPercent(curriculum.average_quiz_score) }}</td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100" @click="openReportSummary(curriculum, 'curriculum')">
                                    Summary
                                </button>
                            </td>
                        </tr>
                        <tr v-if="reportRows.curricula.length === 0">
                            <td colspan="10" class="px-4 py-8 text-center text-zinc-500">No curricula yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="selectedReportSubject" class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 px-4 py-6" @click.self="closeReportSummary">
            <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-lg bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-zinc-200 px-5 py-4">
                    <div>
                        <p class="text-sm font-medium text-teal-700">{{ subjectTypeLabel() }} workshop summaries</p>
                        <h2 class="mt-1 text-xl font-semibold text-zinc-950">{{ subjectLabel(selectedReportSubject) }}</h2>
                        <p class="mt-1 text-sm text-zinc-500">{{ selectedReportSubject.workshops_count }} workshops, {{ selectedReportSubject.feedback_count }} feedback records</p>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-md px-3 py-2 text-sm font-medium disabled:opacity-70"
                            :class="entitySummaryClass(selectedReportSubject)"
                            :disabled="!allWorkshopSummariesSaved(selectedReportSubject) || !!summaryLoadingWorkshopId"
                            @click="requestEntitySummary"
                        >
                            {{ entitySummaryLabel(selectedReportSubject) }}
                        </button>
                        <button type="button" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800" aria-label="Close report summaries" @click="closeReportSummary">
                            x
                        </button>
                    </div>
                </div>

                <div class="overflow-y-auto px-5 py-4">
                    <div class="overflow-hidden rounded-md border border-zinc-200">
                        <table class="min-w-full divide-y divide-zinc-200 text-sm">
                            <thead class="bg-zinc-50 text-left text-zinc-500">
                                <tr>
                                    <th class="px-4 py-3 font-medium">Workshop</th>
                                    <th class="px-4 py-3 font-medium">Status</th>
                                    <th class="px-4 py-3 font-medium">Participants</th>
                                    <th class="px-4 py-3 font-medium">Feedback</th>
                                    <th class="px-4 py-3 font-medium"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                <tr v-for="workshop in selectedReportSubject.workshops" :key="workshop.id">
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-zinc-950">{{ workshop.title }}</p>
                                        <p class="mt-1 text-xs text-zinc-500">{{ workshop.workshop_date || 'Date not set' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-zinc-700">{{ workshop.status || 'closed' }}</td>
                                    <td class="px-4 py-3 text-zinc-700">{{ workshop.participants_count }}</td>
                                    <td class="px-4 py-3 text-zinc-700">{{ workshop.feedback_count }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            class="rounded-md px-3 py-2 text-sm font-medium disabled:opacity-70"
                                            :class="summaryButtonClass(workshop)"
                                            :disabled="!canGenerateWorkshopSummary(workshop) || !!summaryLoadingWorkshopId"
                                            @click="requestWorkshopSummary(workshop)"
                                        >
                                            {{ summaryButtonLabel(workshop) }}
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="selectedReportSubject.workshops.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-zinc-500">No workshops linked to this {{ subjectTypeLabel().toLowerCase() }}.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="summaryError" class="mt-4 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        {{ summaryError }}
                    </div>

                    <div v-if="selectedSummary" class="mt-4 rounded-md border border-zinc-200">
                        <div class="border-b border-zinc-100 px-4 py-3">
                            <p class="text-sm font-medium text-teal-700">{{ selectedSummary.data.cached ? 'Saved summary' : 'Generated summary' }}</p>
                            <h3 class="mt-1 text-base font-semibold text-zinc-950">{{ selectedSummary.title }}</h3>
                        </div>
                        <div class="divide-y divide-zinc-100">
                            <div v-for="[key, value] in summaryItems(selectedSummary)" :key="key" class="px-4 py-3">
                                <p class="text-xs font-semibold uppercase text-zinc-500">{{ key.replaceAll('_', ' ') }}</p>
                                <pre v-if="typeof value === 'object' && value !== null" class="mt-2 whitespace-pre-wrap rounded-md bg-zinc-50 p-3 text-sm text-zinc-700">{{ formatSummaryValue(value) }}</pre>
                                <p v-else class="mt-1 text-sm text-zinc-800">{{ formatSummaryValue(value) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
