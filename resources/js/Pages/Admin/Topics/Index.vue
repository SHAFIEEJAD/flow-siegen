<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    topics: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const destroy = (topic) => {
    deleteForm.delete(route('admin.topics.destroy', topic.id));
};
</script>

<template>
    <Head title="Topics" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Workshop knowledge base</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Topics</h1>
            </div>
            <Link :href="route('admin.topics.create')" class="w-fit rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white">
                Add topic
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Topic</th>
                        <th class="px-4 py-3 font-medium">Description</th>
                        <th class="px-4 py-3 font-medium">Usage</th>
                        <th class="px-4 py-3 font-medium">Created by</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="topic in topics" :key="topic.id">
                        <td class="px-4 py-3 font-medium text-zinc-950">{{ topic.title }}</td>
                        <td class="max-w-md px-4 py-3 text-zinc-600">
                            {{ topic.description || 'No description yet' }}
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ topic.curricula_count }} curricula, {{ topic.facilitators_count }} facilitators
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ topic.creator?.name || 'System' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.topics.edit', topic.id)" class="font-medium text-teal-700 underline">
                                    Edit
                                </Link>
                                <button type="button" class="font-medium text-red-700 underline" @click="destroy(topic)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="topics.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">
                            No topics yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
