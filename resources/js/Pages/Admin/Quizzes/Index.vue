<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});
</script>

<template>
    <Head title="Quizzes" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Admin</p>
            <h1 class="text-2xl font-semibold">Quizzes</h1>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white p-6 text-sm text-zinc-500">
            Quiz setup, question banks, answer options, and attempts will live here.
        </div>
    </section>
</template>
