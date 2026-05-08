<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    participantRows: {
        type: Array,
        default: () => [],
    },
});

const formatDate = (value) => value ? new Intl.DateTimeFormat(undefined, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
}).format(new Date(value)) : 'Date not set';
</script>

<template>
    <Head title="Participants" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Workshop participation</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Participants</h1>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">ID</th>
                        <th class="px-4 py-3 font-medium">Participant</th>
                        <th class="px-4 py-3 font-medium">Workshop</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Confirmed</th>
                        <th class="px-4 py-3 font-medium">Quizzes</th>
                        <th class="px-4 py-3 font-medium">Feedback</th>
                        <th class="px-4 py-3 font-medium">Overall</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="row in participantRows" :key="`${row.workshop?.id}-${row.id}`">
                        <td class="px-4 py-3 font-medium text-zinc-950">#{{ row.id }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-950">{{ row.username }}</p>
                            <p class="mt-1 text-xs text-zinc-500">
                                {{ row.age ? `${row.age} years` : 'Age not set' }}{{ row.school_type ? `, ${row.school_type}` : '' }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <Link v-if="row.workshop" :href="route('admin.workshops.edit', row.workshop.id)" class="font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:text-teal-800">
                                {{ row.workshop.title }}
                            </Link>
                            <p v-else class="font-medium text-zinc-950">No workshop</p>
                            <p class="mt-1 text-xs text-zinc-500">
                                {{ formatDate(row.workshop?.workshop_date) }}{{ row.workshop?.workshop_location ? `, ${row.workshop.workshop_location}` : '' }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="row.email ? 'bg-teal-100 text-teal-800' : 'bg-red-100 text-red-700'">
                                {{ row.email ? 'Provided' : 'Missing' }}
                            </span>
                            <p v-if="row.email" class="mt-1 max-w-[12rem] truncate text-xs text-zinc-500">{{ row.email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="row.email_confirmed ? 'bg-teal-100 text-teal-800' : 'bg-zinc-100 text-zinc-600'">
                                {{ row.email_confirmed ? 'Yes' : 'No' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ row.quizzes_done_count }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="row.has_feedback ? 'bg-teal-100 text-teal-800' : 'bg-zinc-100 text-zinc-600'">
                                {{ row.has_feedback ? 'Submitted' : 'No feedback' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ row.overall_rating ? `${row.overall_rating}/5` : 'Not rated' }}
                        </td>
                    </tr>
                    <tr v-if="participantRows.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center text-zinc-500">
                            No workshop participants yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
