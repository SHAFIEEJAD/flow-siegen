<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});
</script>

<template>
    <Head title="Reports" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Admin</p>
            <h1 class="text-2xl font-semibold">Reports and statistics</h1>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white p-6 text-sm text-zinc-500">
            Basic statistics and workshop evaluation indicators will live here.
        </div>
    </section>
</template>
