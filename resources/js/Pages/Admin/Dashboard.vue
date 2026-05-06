<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});

const stats = [
    { label: 'Active workshops', value: '0' },
    { label: 'Registered participants', value: '0' },
    { label: 'Feedback responses', value: '0' },
    { label: 'Equipment issues', value: '0' },
];

const workAreas = [
    'Workshop planning',
    'Attendance tracking',
    'Feedback collection',
    'Quiz assessment',
    'Equipment monitoring',
    'Curriculum improvement',
];
</script>

<template>
    <Head title="Admin Dashboard" />

    <section class="space-y-6">
        <div class="flex flex-col gap-2">
            <p class="text-sm font-medium text-teal-700">Admin dashboard</p>
            <h1 class="text-3xl font-semibold text-zinc-950">FLOW Siegen workshop overview</h1>
            <p class="max-w-3xl text-zinc-600">
                Track Mobile FabLab workshops, participants, learning signals, feedback, and equipment issues from one working surface.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article v-for="stat in stats" :key="stat.label" class="rounded-lg border border-zinc-200 bg-white p-5">
                <p class="text-sm font-medium text-zinc-500">{{ stat.label }}</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950">{{ stat.value }}</p>
            </article>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-lg border border-zinc-200 bg-white p-5 lg:col-span-2">
                <h2 class="text-lg font-semibold">Today and upcoming</h2>
                <div class="mt-4 rounded-md border border-dashed border-zinc-300 p-6 text-sm text-zinc-500">
                    Workshop schedule data will appear here when controllers pass it to the page.
                </div>
            </section>

            <section class="rounded-lg border border-zinc-200 bg-white p-5">
                <h2 class="text-lg font-semibold">MVP areas</h2>
                <ul class="mt-4 space-y-3 text-sm text-zinc-600">
                    <li v-for="area in workAreas" :key="area" class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-teal-700"></span>
                        {{ area }}
                    </li>
                </ul>
            </section>
        </div>
    </section>
</template>
