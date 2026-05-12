<script setup>
import { computed, defineAsyncComponent, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import ImpactMap from '../../Components/ImpactMap.vue';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    dashboard: {
        type: Object,
        required: true,
    },
});

const BusEquipmentViewer = defineAsyncComponent(() => import('../../Components/BusEquipmentViewer.vue'));
const resolveForm = useForm({});

const tabs = [
    { key: 'overview', label: 'Overview' },
    { key: 'impact', label: 'Workshops Impact' },
    { key: 'feedback', label: 'Feedback' },
    { key: 'operations', label: 'Equipment' },
];

const activeTab = ref('overview');

const chartFrame = {
    left: 62,
    right: 970,
    top: 42,
    middle: 162,
    bottom: 282,
};

const activitySeries = computed(() => props.dashboard.activity.series.map((series, index) => ({
    ...series,
    index,
    max: Math.max(1, ...series.values.map((value) => Number(value || 0))),
    latest: Number(series.values[series.values.length - 1] || 0),
})));

const chartPoints = (series) => series.values
    .map((value, index) => {
        const x = series.values.length === 1
            ? chartFrame.left
            : chartFrame.left + (index / (series.values.length - 1)) * (chartFrame.right - chartFrame.left);
        const y = Math.max(
            chartFrame.top - 14,
            Math.min(
                chartFrame.bottom,
                chartFrame.bottom - (Number(value) / series.max) * (chartFrame.bottom - chartFrame.top) - (series.index * 7),
            ),
        );

        return `${x},${y}`;
    })
    .join(' ');

const chartPointObjects = (series) => series.values.map((value, index) => {
    const x = series.values.length === 1
        ? chartFrame.left
        : chartFrame.left + (index / (series.values.length - 1)) * (chartFrame.right - chartFrame.left);
    const y = Math.max(
        chartFrame.top - 14,
        Math.min(
            chartFrame.bottom,
            chartFrame.bottom - (Number(value) / series.max) * (chartFrame.bottom - chartFrame.top) - (series.index * 7),
        ),
    );

    return { x, y, value };
});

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

const resolveIssue = (item) => {
    resolveForm.patch(route('admin.equipment.resolve-issue', item.equipment_id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="FabLab Ecosystem Dashboard" />

    <section class="space-y-8">
        <div class="text-center">
            <nav class="flex justify-center overflow-x-auto" aria-label="Dashboard sections">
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

        <section v-if="activeTab === 'overview'" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article v-for="kpi in dashboard.kpis" :key="kpi.label" class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">{{ kpi.label }}</p>
                    <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ kpi.value }}</p>
                    <p class="mt-2 text-sm text-zinc-500">{{ kpi.detail }}</p>
                </article>
            </div>

            <div class="space-y-4">
                <div>
                    <h2 class="text-2xl font-semibold text-zinc-950">Monthly activity overview</h2>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-white p-5">
                    <div class="flex flex-wrap gap-4 text-sm">
                        <span v-for="series in activitySeries" :key="series.label" class="flex items-center gap-2 text-zinc-600">
                            <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: series.color }"></span>
                            {{ series.label }}
                            <span class="text-zinc-400">latest {{ series.latest }}</span>
                        </span>
                    </div>

                    <div class="mt-6 overflow-x-auto">
                        <svg viewBox="0 0 1000 320" class="h-80 min-w-[900px] w-full">
                            <text x="18" y="24" fill="#71717a" font-size="14">Relative trend</text>
                            <text x="516" y="318" fill="#71717a" font-size="14" text-anchor="middle">Month</text>
                            <text x="18" y="47" fill="#a1a1aa" font-size="13">100%</text>
                            <text x="26" y="167" fill="#a1a1aa" font-size="13">50%</text>
                            <text x="34" y="287" fill="#a1a1aa" font-size="13">0%</text>

                            <line
                                v-for="y in [chartFrame.top, chartFrame.middle, chartFrame.bottom]"
                                :key="y"
                                :x1="chartFrame.left"
                                :x2="chartFrame.right"
                                :y1="y"
                                :y2="y"
                                stroke="#e4e4e7"
                                stroke-width="1"
                            />
                            <line :x1="chartFrame.left" :x2="chartFrame.left" :y1="chartFrame.top" :y2="chartFrame.bottom" stroke="#d4d4d8" stroke-width="1" />
                            <line :x1="chartFrame.left" :x2="chartFrame.right" :y1="chartFrame.bottom" :y2="chartFrame.bottom" stroke="#d4d4d8" stroke-width="1" />

                            <g v-for="series in activitySeries" :key="series.label">
                                <polyline
                                    :points="chartPoints(series)"
                                    fill="none"
                                    :stroke="series.color"
                                    :stroke-width="series.label === 'Participants' ? 3 : 2.4"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    vector-effect="non-scaling-stroke"
                                />
                                <circle
                                    v-for="point in chartPointObjects(series)"
                                    :key="`${series.label}-${point.x}`"
                                    :cx="point.x"
                                    :cy="point.y"
                                    :r="series.label === 'Participants' ? 4.2 : 3.4"
                                    fill="white"
                                    :stroke="series.color"
                                    :stroke-width="series.label === 'Participants' ? 2 : 1.6"
                                    vector-effect="non-scaling-stroke"
                                >
                                    <title>{{ `${series.label}: ${point.value}` }}</title>
                                </circle>
                            </g>
                        </svg>
                        <div class="grid min-w-[900px] grid-cols-12 gap-2 pl-[6.2%] pr-[3%] text-xs text-zinc-500">
                            <span v-for="label in dashboard.activity.labels" :key="label">{{ label }}</span>
                        </div>
                        <p class="mt-3 text-xs text-zinc-500">
                            Each line is scaled to its own peak so workshops, feedback, and participants stay visible together.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="activeTab === 'impact'" class="space-y-4">
            <div>
                <p class="text-sm font-medium text-teal-700">Educational impact</p>
            </div>

            <ImpactMap :workshops="dashboard.impact.mapPoints" />

            <div class="grid gap-4 lg:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Average quiz score improvement</p>
                    <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ formatImprovement(dashboard.impact.quizImprovement) }}</p>
                    <p class="mt-2 text-sm text-zinc-500">Calculated from quizzes marked as pre and post.</p>
                </article>

                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Top curriculum by feedback</p>
                    <p class="mt-3 text-xl font-semibold text-zinc-950">{{ dashboard.impact.topCurriculum.label }}</p>
                    <p class="mt-2 text-sm text-zinc-500">
                        {{ dashboard.impact.topCurriculum.value !== null ? `${dashboard.impact.topCurriculum.value}/5 average from ${dashboard.impact.topCurriculum.feedback_count} ratings` : 'Waiting for curriculum ratings' }}
                    </p>
                </article>

                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Top curriculum by quiz results</p>
                    <p class="mt-3 text-xl font-semibold text-zinc-950">{{ dashboard.impact.topQuizCurriculum.label }}</p>
                    <p class="mt-2 text-sm text-zinc-500">
                        {{ dashboard.impact.topQuizCurriculum.value !== null ? `${dashboard.impact.topQuizCurriculum.value}% average from ${dashboard.impact.topQuizCurriculum.attempt_count} attempts` : 'Waiting for quiz results' }}
                    </p>
                </article>

                <article class="rounded-lg border border-zinc-200 bg-white p-5">
                    <p class="text-sm font-medium text-zinc-500">Highest-rated facilitator</p>
                    <p class="mt-3 text-xl font-semibold text-zinc-950">{{ dashboard.impact.highestRatedFacilitator.label }}</p>
                    <p class="mt-2 text-sm text-zinc-500">
                        {{ dashboard.impact.highestRatedFacilitator.value ? `${dashboard.impact.highestRatedFacilitator.value}/5 average` : 'Waiting for facilitator ratings' }}
                    </p>
                </article>
            </div>

        </section>

        <section v-if="activeTab === 'feedback'" class="space-y-4">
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

        <section v-if="activeTab === 'operations'" class="space-y-4">
            <BusEquipmentViewer :equipment="dashboard.operations.equipmentInventory" />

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
                        <div v-for="item in dashboard.operations.maintenanceOverdue" :key="`${item.type}-${item.equipment_id}-${item.label}`" class="flex items-start justify-between gap-3 text-sm">
                            <span>
                                <span class="block font-medium text-zinc-700">{{ item.label }}</span>
                                <span class="block text-zinc-500">{{ item.value }}</span>
                                <span v-if="item.workshop" class="block text-xs text-zinc-400">{{ item.workshop }}</span>
                            </span>
                            <button
                                v-if="item.type === 'reported_issue'"
                                type="button"
                                class="rounded-md bg-green-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="resolveForm.processing"
                                @click="resolveIssue(item)"
                            >
                                Resolved
                            </button>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-zinc-500">No overdue maintenance records.</p>
                </div>
            </div>
        </section>
    </section>
</template>
