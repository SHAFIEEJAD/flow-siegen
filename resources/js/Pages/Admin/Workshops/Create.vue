<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import WorkshopForm from './Partials/WorkshopForm.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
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
});

const form = useForm({
    organization_id: '',
    group_type_id: '',
    related_workshop_id: '',
    title: '',
    description: '',
    workshop_location: '',
    latitude: '',
    longitude: '',
    workshop_date: '',
    starting_time: '',
    ending_time: '',
    is_dynamic_feedback: false,
    expected_participants_count: '',
    actual_participants_count: 0,
    received_feedback_count: 0,
    indoor_or_outdoor: '',
    power_available: false,
    toilet_available: false,
    wifi_available: false,
    weather_condition: '',
    bus_parking_condition: '',
    facilitator_assignments: props.facilitators.map((facilitator) => ({
        facilitator_id: facilitator.id,
        selected: false,
        role_in_workshop: '',
        facilitator_reflection: '',
    })),
    topic_ids: [],
    curriculum_ids: [],
    quiz_ids: [],
    equipment_ids: [],
    badge_ids: [],
    feedback_question_ids: [],
});

const submit = () => {
    if (form.processing) {
        return;
    }

    form.post(route('admin.workshops.store'));
};
</script>

<template>
    <Head title="Add Workshop" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Workshop planning</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Add workshop</h1>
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
            submit-label="Create"
            @submit="submit"
        />
    </section>
</template>
