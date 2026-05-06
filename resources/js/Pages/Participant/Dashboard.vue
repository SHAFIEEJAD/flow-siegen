<script setup>
import { Head } from '@inertiajs/vue3';
import ParticipantLayout from '../../Layouts/ParticipantLayout.vue';

defineOptions({
    layout: ParticipantLayout,
});
</script>

<template>
    <Head title="Participant Dashboard" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Participant dashboard</p>
            <h1 class="text-2xl font-semibold">Your workshop space</h1>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <a href="/participant/feedback" class="rounded-lg border border-zinc-200 p-5 hover:border-teal-700">
                <h2 class="font-semibold">Submit feedback</h2>
                <p class="mt-2 text-sm text-zinc-500">Share your workshop experience.</p>
            </a>
            <a href="/participant/quizzes" class="rounded-lg border border-zinc-200 p-5 hover:border-teal-700">
                <h2 class="font-semibold">Take a quiz</h2>
                <p class="mt-2 text-sm text-zinc-500">Complete assigned learning checks.</p>
            </a>
            <a href="/participant/equipment-issues" class="rounded-lg border border-zinc-200 p-5 hover:border-teal-700">
                <h2 class="font-semibold">Report equipment</h2>
                <p class="mt-2 text-sm text-zinc-500">Flag blocked or broken tools.</p>
            </a>
        </div>
    </section>
</template>
