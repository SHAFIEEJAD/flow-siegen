<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    feedbackIntelligence: {
        type: Object,
        required: true,
    },
});

const selectedStatement = ref(null);
const activeWorkshopId = ref(null);

const sentimentTotal = computed(() => {
    const sentiment = props.feedbackIntelligence.sentiment;

    return Math.max(1, sentiment.positive + sentiment.neutral + sentiment.negative);
});

const sentimentRows = computed(() => [
    { label: 'Positive', value: props.feedbackIntelligence.sentiment.positive, class: 'bg-teal-700' },
    { label: 'Neutral', value: props.feedbackIntelligence.sentiment.neutral, class: 'bg-zinc-500' },
    { label: 'Negative', value: props.feedbackIntelligence.sentiment.negative, class: 'bg-orange-700' },
]);

const activeWorkshop = computed(() => {
    if (!selectedStatement.value) {
        return null;
    }

    return selectedStatement.value.workshops.find((workshop) => workshop.id === activeWorkshopId.value)
        || selectedStatement.value.workshops[0]
        || null;
});

const openStatement = (statement) => {
    selectedStatement.value = statement;
    activeWorkshopId.value = statement.workshops?.[0]?.id || null;
};

const closeStatement = () => {
    selectedStatement.value = null;
    activeWorkshopId.value = null;
};

const widthFor = (value, total) => `${Math.max(4, (Number(value || 0) / Math.max(1, total)) * 100)}%`;
</script>

<template>
    <Head title="Feedback" />

    <section class="space-y-6">
        <div>
            <p class="text-sm font-medium text-teal-700">Admin</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Feedback</h1>
            <p class="mt-1 text-sm text-zinc-500">Real participant comments, ratings, dynamic answers, and saved NLP JSON signals.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <article class="rounded-lg border border-zinc-200 bg-white p-5">
                <p class="text-sm font-medium text-zinc-500">Feedback records</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ feedbackIntelligence.coverage.feedback_count }}</p>
            </article>
            <article class="rounded-lg border border-zinc-200 bg-white p-5">
                <p class="text-sm font-medium text-zinc-500">Workshops covered</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ feedbackIntelligence.coverage.workshop_count }}</p>
            </article>
            <article class="rounded-lg border border-zinc-200 bg-white p-5">
                <p class="text-sm font-medium text-zinc-500">Evidence comments</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ feedbackIntelligence.coverage.comment_count }}</p>
            </article>
            <article class="rounded-lg border border-zinc-200 bg-white p-5">
                <p class="text-sm font-medium text-zinc-500">NLP JSON statements</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ feedbackIntelligence.coverage.nlp_statement_count }}</p>
            </article>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-lg border border-zinc-200 bg-white p-5">
                <h2 class="text-base font-semibold text-zinc-950">Sentiment</h2>
                <div class="mt-4 space-y-3">
                    <div v-for="row in sentimentRows" :key="row.label">
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-zinc-700">{{ row.label }}</span>
                            <span class="text-zinc-500">{{ row.value }}</span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-zinc-100">
                            <div class="h-2 rounded-full" :class="row.class" :style="{ width: widthFor(row.value, sentimentTotal) }"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-zinc-200 bg-white p-5">
                <h2 class="text-base font-semibold text-zinc-950">Top strengths</h2>
                <div class="mt-4 space-y-3">
                    <div v-for="theme in feedbackIntelligence.positiveThemes" :key="theme.label" class="flex justify-between gap-3 text-sm">
                        <span class="font-medium text-zinc-700">{{ theme.label }}</span>
                        <span class="text-zinc-500">{{ theme.value }}</span>
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-zinc-200 bg-white p-5">
                <h2 class="text-base font-semibold text-zinc-950">Top complaints</h2>
                <div class="mt-4 space-y-3">
                    <div v-for="theme in feedbackIntelligence.bottlenecks" :key="theme.label" class="flex justify-between gap-3 text-sm">
                        <span class="font-medium text-zinc-700">{{ theme.label }}</span>
                        <span class="text-zinc-500">{{ theme.value }}</span>
                    </div>
                </div>
            </section>
        </div>

        <section class="rounded-lg border border-zinc-200 bg-white p-5">
            <h2 class="text-base font-semibold text-zinc-950">Repeated strengths and complaints</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                <button
                    v-for="statement in feedbackIntelligence.repeatedStatements"
                    :key="`${statement.type}-${statement.label}`"
                    type="button"
                    class="rounded-full border px-3 py-2 text-left text-sm font-medium transition hover:-translate-y-0.5 hover:shadow-sm"
                    :class="statement.type === 'complaint'
                        ? 'border-orange-200 bg-orange-50 text-orange-800 hover:border-orange-400'
                        : 'border-teal-200 bg-teal-50 text-teal-800 hover:border-teal-400'"
                    @click="openStatement(statement)"
                >
                    {{ statement.label }}
                    <span class="ml-2 text-xs opacity-70">{{ statement.value }}</span>
                </button>
                <p v-if="feedbackIntelligence.repeatedStatements.length === 0" class="text-sm text-zinc-500">
                    No repeated feedback statements yet.
                </p>
            </div>
        </section>

        <div v-if="selectedStatement" class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4" role="dialog" aria-modal="true">
            <div class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-lg bg-white shadow-xl">
                <div class="shrink-0 flex items-start justify-between gap-4 border-b border-zinc-200 px-5 py-4">
                    <div>
                        <p class="text-xs font-semibold uppercase" :class="selectedStatement.type === 'complaint' ? 'text-orange-700' : 'text-teal-700'">
                            {{ selectedStatement.type === 'complaint' ? 'Repeated complaint' : 'Repeated strength' }}
                        </p>
                        <h3 class="mt-1 text-xl font-semibold text-zinc-950">{{ selectedStatement.label }}</h3>
                        <p class="mt-1 text-sm text-zinc-500">{{ selectedStatement.value }} matching signals from {{ selectedStatement.workshops.length }} workshops.</p>
                    </div>
                    <button type="button" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50" @click="closeStatement">
                        Close
                    </button>
                </div>

                <div class="grid min-h-0 flex-1 overflow-hidden lg:grid-cols-[260px,1fr]">
                    <div class="max-h-64 overflow-y-auto border-b border-zinc-200 p-3 lg:max-h-none lg:border-b-0 lg:border-r">
                        <button
                            v-for="workshop in selectedStatement.workshops"
                            :key="workshop.id"
                            type="button"
                            class="mb-2 w-full rounded-md px-3 py-2 text-left text-sm transition"
                            :class="activeWorkshopId === workshop.id ? 'bg-zinc-900 text-white' : 'bg-zinc-50 text-zinc-700 hover:bg-zinc-100'"
                            @click="activeWorkshopId = workshop.id"
                        >
                            <span class="block font-medium">{{ workshop.title }}</span>
                            <span class="mt-0.5 block text-xs opacity-75">{{ workshop.date || 'No date' }} - {{ workshop.comments.length }} comments</span>
                        </button>
                    </div>

                    <div v-if="activeWorkshop" class="min-h-0 overflow-y-auto p-5">
                        <div class="sticky top-0 z-10 -mx-5 -mt-5 mb-4 border-b border-zinc-200 bg-white px-5 py-4">
                            <h4 class="text-lg font-semibold text-zinc-950">{{ activeWorkshop.title }}</h4>
                            <p class="text-sm text-zinc-500">
                                {{ activeWorkshop.date || 'No date recorded' }}
                                <span v-if="activeWorkshop.matched_by_nlp">- matched in saved NLP JSON</span>
                            </p>
                        </div>

                        <div class="space-y-3">
                            <article v-for="comment in activeWorkshop.comments" :key="comment.id" class="rounded-lg border border-zinc-200 bg-zinc-50 p-4">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-zinc-500">
                                    <span class="font-medium text-zinc-700">{{ comment.participant }}</span>
                                    <span>{{ comment.source }}</span>
                                    <span v-if="comment.rating_overall">{{ comment.rating_overall }}/5</span>
                                    <span class="rounded-full px-2 py-0.5" :class="comment.sentiment === 'negative' ? 'bg-orange-100 text-orange-800' : comment.sentiment === 'positive' ? 'bg-teal-100 text-teal-800' : 'bg-zinc-200 text-zinc-700'">
                                        {{ comment.sentiment }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm leading-6 text-zinc-800">{{ comment.text }}</p>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
