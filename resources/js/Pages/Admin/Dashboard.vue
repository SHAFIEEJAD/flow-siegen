<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    dashboard: {
        type: Object,
        required: true,
    },
});

const tabs = [
    { label: 'Overview', target: '#overview' },
    { label: 'Activity', target: '#activity' },
    { label: 'Impact', target: '#impact' },
    { label: 'Feedback', target: '#feedback-intelligence' },
    { label: 'Operations', target: '#operations' },
];

const maxActivityValue = computed(() => Math.max(
    1,
    ...props.dashboard.activity.series.flatMap((series) => series.values),
));

const chartPoints = (values) => values
    .map((value, index) => {
        const x = values.length === 1 ? 50 : (index / (values.length - 1)) * 100;
        const y = 92 - (Number(value) / maxActivityValue.value) * 76;

        return `${x},${y}`;
    })
    .join(' ');

const barWidth = (value, items) => {
    const max = Math.max(1, ...items.map((item) => Number(item.value || 0)));

    return `${Math.max(8, (Number(value || 0) / max) * 100)}%`;
};

const totalSentiment = computed(() => {
    const sentiment = props.dashboard.feedbackIntelligence.sentiment;

    return Math.max(1, sentiment.positive + sentiment.neutral + sentiment.negative);
});

const sentimentSegments = computed(() => {
    const sentiment = props.dashboard.feedbackIntelligence.sentiment;
    let offset = 25;

    return [
        { label: 'Positive', value: sentiment.positive, color: '#0f766e' },
        { label: 'Neutral', value: sentiment.neutral, color: '#64748b' },
        { label: 'Negative', value: sentiment.negative, color: '#c2410c' },
    ].map((segment) => {
        const dash = (segment.value / totalSentiment.value) * 100;
        const item = { ...segment, dash, offset };
        offset -= dash;

        return item;
    });
});

const formatImprovement = (value) => value === null ? 'No paired quizzes yet' : `${Math.round(value) > 0 ? '+' : ''}${Math.round(value)}%`;
</script>

<template>
    <Head title="FabLab Ecosystem Dashboard" />

    <section class="space-y-8">
        <div class="space-y-5" id="overview">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-sm font-medium text-teal-700">Main dashboard</p>
                    <h1 class="mt-1 text-3xl font-semibold text-zinc-950 sm:text-4xl">What is happening in the FabLab ecosystem right now?</h1>
                    <p class="mt-3 text-base text-zinc-600">
                        A research-oriented cockpit for longitudinal workshop activity, educational impact, qualitative feedback, and Mobile FabLab operational health.
                    </p>
                </div>
            </div>

            <nav class="flex gap-2 overflow-x-auto border-b border-zinc-200 pb-2" aria-label="Dashboard sections">
                <a
                    v-for="tab in tabs"
                    :key="tab.target"
                    :href="tab.target"
                    class="whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium text-zinc-600 transition hover:bg-white hover:text-teal-800"
                >
                    {{ tab.label }}
                </a>
            </nav>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article v-for="kpi in dashboard.kpis" :key="kpi.label" class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">{{ kpi.label }}</p>
                    <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ kpi.value }}</p>
                    <p class="mt-2 text-sm text-zinc-500">{{ kpi.detail }}</p>
                </article>
            </div>
        </div>

        <section id="activity" class="space-y-4 scroll-mt-24">
            <div>
                <p class="text-sm font-medium text-teal-700">Workshop activity timeline</p>
                <h2 class="text-2xl font-semibold text-zinc-950">Longitudinal ecosystem tracking</h2>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white p-5">
                <div class="flex flex-wrap gap-4 text-sm">
                    <span v-for="series in dashboard.activity.series" :key="series.label" class="flex items-center gap-2 text-zinc-600">
                        <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: series.color }"></span>
                        {{ series.label }}
                    </span>
                </div>

                <div class="mt-6 overflow-x-auto">
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="h-72 min-w-[760px] w-full">
                        <line v-for="y in [16, 35, 54, 73, 92]" :key="y" x1="0" x2="100" :y1="y" :y2="y" stroke="#e4e4e7" stroke-width="0.35" />
                        <polyline
                            v-for="series in dashboard.activity.series"
                            :key="series.label"
                            :points="chartPoints(series.values)"
                            fill="none"
                            :stroke="series.color"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <div class="grid min-w-[760px] grid-cols-12 gap-2 text-xs text-zinc-500">
                        <span v-for="label in dashboard.activity.labels" :key="label">{{ label }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section id="impact" class="space-y-4 scroll-mt-24">
            <div>
                <p class="text-sm font-medium text-teal-700">Educational impact</p>
                <h2 class="text-2xl font-semibold text-zinc-950">Learning signals for curriculum improvement</h2>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Average quiz score improvement</p>
                    <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ formatImprovement(dashboard.impact.quizImprovement) }}</p>
                    <p class="mt-2 text-sm text-zinc-500">Calculated from quizzes marked as pre and post.</p>
                </article>

                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Top curriculum</p>
                    <p class="mt-3 text-xl font-semibold text-zinc-950">{{ dashboard.impact.topCurriculum.label }}</p>
                    <p class="mt-2 text-sm text-zinc-500">{{ dashboard.impact.topCurriculum.value }} workshop uses</p>
                </article>

                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Highest-rated facilitator</p>
                    <p class="mt-3 text-xl font-semibold text-zinc-950">{{ dashboard.impact.highestRatedFacilitator.label }}</p>
                    <p class="mt-2 text-sm text-zinc-500">
                        {{ dashboard.impact.highestRatedFacilitator.value ? `${dashboard.impact.highestRatedFacilitator.value}/5 average` : 'Waiting for facilitator ratings' }}
                    </p>
                </article>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white p-5">
                <h3 class="text-base font-semibold text-zinc-950">Most engaging topics</h3>
                <div class="mt-4 space-y-3">
                    <div v-for="topic in dashboard.impact.topTopics" :key="topic.label" class="space-y-1">
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <span class="font-medium text-zinc-700">{{ topic.label }}</span>
                            <span class="text-zinc-500">{{ topic.value }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-zinc-100">
                            <div class="h-2 rounded-full bg-blue-600" :style="{ width: barWidth(topic.value, dashboard.impact.topTopics) }"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="feedback-intelligence" class="space-y-4 scroll-mt-24">
            <div>
                <p class="text-sm font-medium text-teal-700">Qualitative feedback intelligence</p>
                <h2 class="text-2xl font-semibold text-zinc-950">Themes, bottlenecks, complaints, and sentiment</h2>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-lg border border-zinc-200 bg-white p-5">
                    <h3 class="text-base font-semibold text-zinc-950">Top positive themes</h3>
                    <div class="mt-4 space-y-3">
                        <div v-for="theme in dashboard.feedbackIntelligence.positiveThemes" :key="theme.label" class="space-y-1">
                            <div class="flex items-center justify-between gap-4 text-sm">
                                <span class="font-medium text-zinc-700">{{ theme.label }}</span>
                                <span class="text-zinc-500">{{ theme.value }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-zinc-100">
                                <div class="h-2 rounded-full bg-teal-700" :style="{ width: barWidth(theme.value, dashboard.feedbackIntelligence.positiveThemes) }"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-white p-5">
                    <h3 class="text-base font-semibold text-zinc-950">Top issues</h3>
                    <div class="mt-4 space-y-3">
                        <div v-for="theme in dashboard.feedbackIntelligence.bottlenecks" :key="theme.label" class="space-y-1">
                            <div class="flex items-center justify-between gap-4 text-sm">
                                <span class="font-medium text-zinc-700">{{ theme.label }}</span>
                                <span class="text-zinc-500">{{ theme.value }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-zinc-100">
                                <div class="h-2 rounded-full bg-orange-700" :style="{ width: barWidth(theme.value, dashboard.feedbackIntelligence.bottlenecks) }"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-white p-5">
                    <h3 class="text-base font-semibold text-zinc-950">Sentiment distribution</h3>
                    <div class="mt-5 flex items-center justify-center">
                        <svg viewBox="0 0 42 42" class="h-44 w-44 -rotate-90">
                            <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#f4f4f5" stroke-width="6"></circle>
                            <circle
                                v-for="segment in sentimentSegments"
                                :key="segment.label"
                                cx="21"
                                cy="21"
                                r="15.915"
                                fill="transparent"
                                :stroke="segment.color"
                                stroke-width="6"
                                :stroke-dasharray="`${segment.dash} ${100 - segment.dash}`"
                                :stroke-dashoffset="segment.offset"
                            ></circle>
                        </svg>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs text-zinc-600">
                        <span v-for="segment in sentimentSegments" :key="segment.label">
                            <span class="block font-semibold text-zinc-950">{{ segment.value }}</span>
                            {{ segment.label }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white p-5">
                <h3 class="text-base font-semibold text-zinc-950">Repeated strengths and complaints</h3>
                <div class="mt-4 flex flex-wrap gap-3">
                    <span
                        v-for="tag in dashboard.feedbackIntelligence.tagCloud"
                        :key="tag.label"
                        class="rounded-full border border-zinc-200 bg-zinc-50 px-3 py-2 font-medium text-zinc-700"
                        :class="tag.value >= 3 ? 'text-base' : 'text-sm'"
                    >
                        {{ tag.label }}
                    </span>
                </div>
            </div>
        </section>

        <section id="operations" class="space-y-4 scroll-mt-24">
            <div>
                <p class="text-sm font-medium text-teal-700">Equipment and operational health</p>
                <h2 class="text-2xl font-semibold text-zinc-950">Infrastructure signals from the Mobile FabLab</h2>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-lg border border-zinc-200 bg-white p-5 lg:col-span-2">
                    <h3 class="text-base font-semibold text-zinc-950">Most problematic equipment</h3>
                    <div class="mt-4 space-y-3">
                        <div v-for="item in dashboard.operations.problematicEquipment" :key="item.label" class="space-y-1">
                            <div class="flex items-center justify-between gap-4 text-sm">
                                <span class="font-medium text-zinc-700">{{ item.label }}</span>
                                <span class="text-zinc-500">{{ item.value }} issues</span>
                            </div>
                            <div class="h-2 rounded-full bg-zinc-100">
                                <div class="h-2 rounded-full bg-zinc-900" :style="{ width: barWidth(item.value, dashboard.operations.problematicEquipment) }"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-white p-5">
                    <h3 class="text-base font-semibold text-zinc-950">Maintenance overdue</h3>
                    <div v-if="dashboard.operations.maintenanceOverdue.length" class="mt-4 space-y-3">
                        <p v-for="item in dashboard.operations.maintenanceOverdue" :key="item.label" class="flex items-start justify-between gap-3 text-sm">
                            <span class="font-medium text-zinc-700">{{ item.label }}</span>
                            <span class="text-right text-zinc-500">{{ item.value }}</span>
                        </p>
                    </div>
                    <p v-else class="mt-4 text-sm text-zinc-500">No overdue maintenance records.</p>
                </div>
            </div>
        </section>
    </section>
</template>
