<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import WorkshopForm from './Partials/WorkshopForm.vue';
import { Head, useForm } from '@inertiajs/vue3';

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
    equipment: { type: Array, default: () => [] },
    badges: { type: Array, default: () => [] },
    feedbackQuestions: { type: Array, default: () => [] },
    locationOptions: { type: Array, default: () => [] },
});

const form = useForm({
    organization_id: props.workshop.organization_id || '',
    group_type_id: props.workshop.group_type_id || '',
    related_workshop_id: props.workshop.related_workshop_id || '',
    title: props.workshop.title || '',
    description: props.workshop.description || '',
    workshop_location: props.workshop.workshop_location || '',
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
    equipment_ids: props.workshop.equipment_ids || [],
    badge_ids: props.workshop.badge_ids || [],
    feedback_question_ids: props.workshop.feedback_question_ids || [],
});

const submit = () => {
    if (form.processing) {
        return;
    }

    form.patch(route('admin.workshops.update', props.workshop.id));
};
</script>

<template>
    <Head title="Edit Workshop" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Workshop planning</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit workshop</h1>
        </div>

        <WorkshopForm
            :form="form"
            :organizations="organizations"
            :related-workshops="relatedWorkshops"
            :facilitators="facilitators"
            :topics="topics"
            :curricula="curricula"
            :equipment="equipment"
            :badges="badges"
            :feedback-questions="feedbackQuestions"
            :location-options="locationOptions"
            submit-label="Save"
            @submit="submit"
        />
    </section>
</template>
