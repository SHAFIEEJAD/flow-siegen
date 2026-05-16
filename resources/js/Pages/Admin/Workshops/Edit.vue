<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import WorkshopForm from './Partials/WorkshopForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    workshop: { type: Object, required: true },
    organizations: { type: Array, default: () => [] },
    relatedWorkshops: { type: Array, default: () => [] },
    facilitators: { type: Array, default: () => [] },
    topics: { type: Array, default: () => [] },
    curricula: { type: Array, default: () => [] },
    quizzes: { type: Array, default: () => [] },
    equipment: { type: Array, default: () => [] },
    badges: { type: Array, default: () => [] },
    feedbackQuestions: { type: Array, default: () => [] },
    locationOptions: { type: Array, default: () => [] },
    assignedQuizzes: { type: Array, default: () => [] },
    liveSession: { type: Object, default: () => ({}) },
});

const form = useForm({
    organization_id: props.workshop.organization_id || '',
    group_type_id: props.workshop.group_type_id || '',
    related_workshop_id: props.workshop.related_workshop_id || '',
    status: props.workshop.status || 'closed',
    title: props.workshop.title || '',
    description: props.workshop.description || '',
    workshop_location: props.workshop.workshop_location || '',
    latitude: props.workshop.latitude || '',
    longitude: props.workshop.longitude || '',
    workshop_date: props.workshop.workshop_date || '',
    starting_time: props.workshop.starting_time || '',
    ending_time: props.workshop.ending_time || '',
    is_dynamic_feedback: props.workshop.is_dynamic_feedback || false,
    expected_participants_count: props.workshop.expected_participants_count || '',
    actual_participants_count: props.workshop.actual_participants_count || 0,
    received_feedback_count: props.workshop.received_feedback_count || 0,
    indoor_or_outdoor: props.workshop.indoor_or_outdoor || '',
    power_available: props.workshop.power_available || false,
    toilet_available: props.workshop.toilet_available || false,
    wifi_available: props.workshop.wifi_available || false,
    weather_condition: props.workshop.weather_condition || '',
    bus_parking_condition: props.workshop.bus_parking_condition || '',
    facilitator_assignments: props.workshop.facilitator_assignments || [],
    topic_ids: props.workshop.topic_ids || [],
    curriculum_ids: props.workshop.curriculum_ids || [],
    quiz_ids: props.workshop.quiz_ids || [],
    equipment_ids: props.workshop.equipment_ids || [],
    badge_ids: props.workshop.badge_ids || [],
    feedback_question_ids: props.workshop.feedback_question_ids || [],
});

const liveForm = useForm({});

const liveSessionActiveQuizId = () => props.liveSession.active_quiz_id || props.liveSession.activeQuiz?.id;

const workshopStatus = () => props.workshop.status || 'closed';

const isWorkshopSwitchOn = () => ['open', 'ongoing'].includes(workshopStatus());

const isActiveQuiz = (quiz) => Number(liveSessionActiveQuizId()) === Number(quiz.id)
    && props.liveSession.status === 'quiz_active';

const workshopStatusClass = () => ({
    closed: 'bg-zinc-100 text-zinc-700',
    open: 'bg-teal-100 text-teal-800',
    ongoing: 'bg-amber-100 text-amber-800',
    finished: 'bg-indigo-100 text-indigo-800',
}[workshopStatus()] || 'bg-zinc-100 text-zinc-700');

const feedbackStatusClass = () => props.liveSession.is_feedback_open
    ? 'bg-teal-100 text-teal-800'
    : 'bg-zinc-100 text-zinc-700';

const submit = () => {
    if (form.processing) {
        return;
    }

    form.patch(route('admin.workshops.update', props.workshop.id));
};

const toggleWorkshop = () => {
    const routeName = isWorkshopSwitchOn()
        ? 'admin.workshops.live.close-workshop'
        : 'admin.workshops.live.open-workshop';

    liveForm.post(route(routeName, props.workshop.id), {
        preserveScroll: true,
    });
};

const toggleFeedback = () => {
    if (props.liveSession.is_feedback_open) {
        closeFeedback();
        return;
    }

    openFeedback();
};

const startQuiz = (quiz) => {
    liveForm.post(route('admin.workshops.live.start-quiz', [props.workshop.id, quiz.id]), {
        preserveScroll: true,
    });
};

const endQuiz = () => {
    liveForm.post(route('admin.workshops.live.end-quiz', props.workshop.id), {
        preserveScroll: true,
    });
};

const openFeedback = () => {
    liveForm.post(route('admin.workshops.live.open-feedback', props.workshop.id), {
        preserveScroll: true,
    });
};

const closeFeedback = () => {
    liveForm.post(route('admin.workshops.live.close-feedback', props.workshop.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Edit Workshop" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Workshop planning</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit workshop</h1>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white p-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-4">
                    <h2 class="text-sm font-semibold text-zinc-950">Live workshop controls</h2>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" class="inline-flex items-center gap-3 rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-800 shadow-sm disabled:opacity-40" :disabled="liveForm.processing" role="switch" :aria-checked="isWorkshopSwitchOn()" @click="toggleWorkshop">
                            <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition" :class="isWorkshopSwitchOn() ? 'bg-teal-700' : 'bg-zinc-300'">
                                <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="isWorkshopSwitchOn() ? 'translate-x-5' : 'translate-x-0'"></span>
                            </span>
                            Workshop
                        </button>

                        <button type="button" class="inline-flex items-center gap-3 rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-800 shadow-sm disabled:opacity-40" :disabled="liveForm.processing" role="switch" :aria-checked="liveSession.is_feedback_open" @click="toggleFeedback">
                            <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition" :class="liveSession.is_feedback_open ? 'bg-teal-700' : 'bg-zinc-300'">
                                <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="liveSession.is_feedback_open ? 'translate-x-5' : 'translate-x-0'"></span>
                            </span>
                            Feedback
                        </button>

                        <Link href="/workshop" class="inline-flex items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white hover:bg-zinc-800">
                            User workshop
                        </Link>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-medium">
                    <span class="rounded-full px-3 py-1" :class="workshopStatusClass()">Status: {{ workshopStatus() }}</span>
                    <span class="rounded-full px-3 py-1" :class="feedbackStatusClass()">
                        Feedback: {{ liveSession.is_feedback_open ? 'open' : 'closed' }}
                    </span>
                </div>
            </div>

            <div class="mt-4 overflow-hidden rounded-lg border border-zinc-200">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Assigned quiz</th>
                            <th class="px-4 py-3 font-medium">Curriculum</th>
                            <th class="px-4 py-3 font-medium">Questions</th>
                            <th class="px-4 py-3 font-medium">State</th>
                            <th class="px-4 py-3 font-medium">Controls</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr v-for="quiz in assignedQuizzes" :key="quiz.id" :class="isActiveQuiz(quiz) ? 'bg-teal-50/70' : ''">
                            <td class="px-4 py-3">
                                <p class="font-medium text-zinc-950">{{ quiz.title }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ quiz.quiz_type || 'No type' }}</p>
                            </td>
                            <td class="px-4 py-3 text-zinc-600">
                                {{ quiz.curriculum?.title || 'No curriculum' }}
                            </td>
                            <td class="px-4 py-3 text-zinc-600">{{ quiz.questions_count }}</td>
                            <td class="px-4 py-3">
                                <span v-if="isActiveQuiz(quiz)" class="rounded-full bg-teal-100 px-2 py-1 text-xs font-medium text-teal-800">Active now</span>
                                <span v-else class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-600">Inactive</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <button type="button" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-medium text-white hover:bg-teal-800 disabled:cursor-not-allowed disabled:bg-zinc-200 disabled:text-zinc-500" :disabled="liveForm.processing || isActiveQuiz(quiz)" @click="startQuiz(quiz)">
                                        Start quiz
                                    </button>
                                    <button type="button" class="rounded-md border border-red-300 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:border-red-500 disabled:cursor-not-allowed disabled:border-zinc-200 disabled:text-zinc-400" :disabled="liveForm.processing || !isActiveQuiz(quiz)" @click="endQuiz">
                                        End active quiz
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="assignedQuizzes.length === 0">
                            <td colspan="5" class="px-4 py-6 text-center text-zinc-500">
                                Select one or more quizzes below, then save the workshop.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <WorkshopForm
            :form="form"
            :organizations="organizations"
            :related-workshops="relatedWorkshops"
            :facilitators="facilitators"
            :topics="topics"
            :curricula="curricula"
            :quizzes="quizzes"
            :equipment="equipment"
            :badges="badges"
            :feedback-questions="feedbackQuestions"
            :location-options="locationOptions"
            submit-label="Save"
            @submit="submit"
        />
    </section>
</template>
