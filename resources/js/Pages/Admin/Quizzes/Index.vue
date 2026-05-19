<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    quizzes: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const formatDate = (value) => value ? new Intl.DateTimeFormat(undefined, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
}).format(new Date(value)) : 'Not set';

const destroy = (quiz) => {
    deleteForm.delete(route('admin.quizzes.destroy', quiz.id));
};
</script>

<template>
    <Head title="Quizzes" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Learning assessment</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Quizzes</h1>
            </div>
            <Link :href="route('admin.quizzes.create')" class="inline-flex w-fit items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                Add quiz
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Quiz</th>
                        <th class="px-4 py-3 font-medium">Curriculum</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Questions</th>
                        <th class="px-4 py-3 font-medium">Created</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="quiz in quizzes" :key="quiz.id">
                        <td class="px-4 py-3">
                            <Link :href="route('admin.quizzes.show', quiz.id)" class="font-semibold text-zinc-950 transition hover:text-teal-800">
                                {{ quiz.title }}
                            </Link>
                            <p class="mt-1 line-clamp-1 text-xs text-zinc-500">{{ quiz.description || 'No description' }}</p>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ quiz.curriculum?.title || 'Unassigned' }}
                            <span v-if="quiz.curriculum?.version" class="text-xs text-zinc-400">v{{ quiz.curriculum.version }}</span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ quiz.quiz_type || 'Not set' }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ quiz.questions_count }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ formatDate(quiz.created_at) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.quizzes.show', quiz.id)" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100">
                                    Open
                                </Link>
                                <Link :href="route('admin.quizzes.edit', quiz.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                                    Edit
                                </Link>
                                <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroy(quiz)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="quizzes.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No quizzes yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
