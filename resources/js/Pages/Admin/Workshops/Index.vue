<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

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

const destroy = (workshop) => {
    deleteForm.delete(route('admin.workshops.destroy', workshop.id));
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
            <Link :href="route('admin.workshops.create')" class="w-fit rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white">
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
                        <th class="px-4 py-3 font-medium">Linked data</th>
                        <th class="px-4 py-3 font-medium">Participants</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="workshop in workshops" :key="workshop.id">
                        <td class="max-w-sm px-4 py-3">
                            <Link :href="route('admin.workshops.edit', workshop.id)" class="font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:text-teal-800">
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
                        <td class="px-4 py-3 text-zinc-600">
                            <p>{{ workshop.facilitators_count }} facilitators, {{ workshop.topics_count }} topics</p>
                            <p>{{ workshop.curricula_count }} curricula, {{ workshop.equipment_count }} equipment</p>
                            <p>{{ workshop.badges_count }} badges, {{ workshop.feedback_questions_count }} questions</p>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            <p>{{ workshop.actual_participants_count }} actual</p>
                            <p>{{ workshop.expected_participants_count || 0 }} expected</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.workshops.edit', workshop.id)" class="font-medium text-teal-700 underline">
                                    Edit
                                </Link>
                                <button type="button" class="font-medium text-red-700 underline" @click="destroy(workshop)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="workshops.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No workshops yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
