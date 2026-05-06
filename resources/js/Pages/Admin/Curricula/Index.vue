<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    curricula: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const destroy = (curriculum) => {
    deleteForm.delete(route('admin.curricula.destroy', curriculum.id));
};
</script>

<template>
    <Head title="Curricula" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Learning material</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Curricula</h1>
            </div>
            <Link :href="route('admin.curricula.create')" class="w-fit rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white">
                Add curriculum
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Title</th>
                        <th class="px-4 py-3 font-medium">Topics</th>
                        <th class="px-4 py-3 font-medium">Material</th>
                        <th class="px-4 py-3 font-medium">Level</th>
                        <th class="px-4 py-3 font-medium">Version</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="curriculum in curricula" :key="curriculum.id">
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-950">{{ curriculum.title }}</p>
                            <p class="mt-1 line-clamp-1 text-xs text-zinc-500">{{ curriculum.description || 'No description' }}</p>
                        </td>
                        <td class="max-w-xs px-4 py-3 text-zinc-600">
                            <div v-if="curriculum.topics?.length" class="flex flex-wrap gap-1.5">
                                <span v-for="topic in curriculum.topics" :key="topic.id" class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700">
                                    {{ topic.title }}
                                </span>
                            </div>
                            <span v-else>—</span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            <a v-if="curriculum.is_file_based && curriculum.file_url" :href="curriculum.file_url" target="_blank" class="font-medium text-teal-700 underline">
                                File
                            </a>
                            <a v-else-if="curriculum.material_link" :href="curriculum.material_link" target="_blank" class="font-medium text-teal-700 underline">
                                Link
                            </a>
                            <span v-else>—</span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ curriculum.difficulty_level || '—' }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ curriculum.version }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.curricula.edit', curriculum.id)" class="font-medium text-teal-700 underline">
                                    Edit
                                </Link>
                                <button type="button" class="font-medium text-red-700 underline" @click="destroy(curriculum)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="curricula.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No curricula yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
