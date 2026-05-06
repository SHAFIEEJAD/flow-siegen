<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout,
});
</script>

<template>
    <Head title="Workshops" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Admin</p>
                <h1 class="text-2xl font-semibold">Workshops</h1>
            </div>
            <a href="/admin/workshops/create" class="w-fit rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">
                New workshop
            </a>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white p-6 text-sm text-zinc-500">
            Workshop CRUD table and filters will live here.
        </div>
    </section>
</template>
