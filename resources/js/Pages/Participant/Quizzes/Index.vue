<script setup>
import { Head } from '@inertiajs/vue3';
import ParticipantLayout from '../../../Layouts/ParticipantLayout.vue';

defineOptions({
    layout: ParticipantLayout,
});
</script>

<template>
    <Head title="Participant Quizzes" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Participant</p>
            <h1 class="text-2xl font-semibold">Quizzes</h1>
        </div>

        <div class="rounded-lg border border-zinc-200 p-6 text-sm text-zinc-500">
            Assigned quizzes and attempts will live here.
        </div>
    </section>
</template>
