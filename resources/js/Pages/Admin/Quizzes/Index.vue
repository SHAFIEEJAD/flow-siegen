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
            <Link :href="route('admin.quizzes.create')" class="w-fit rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white">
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
                            <Link :href="route('admin.quizzes.show', quiz.id)" class="font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4">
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
                                <Link :href="route('admin.quizzes.show', quiz.id)" class="font-medium text-teal-700 underline">
                                    Open
                                </Link>
                                <Link :href="route('admin.quizzes.edit', quiz.id)" class="font-medium text-teal-700 underline">
                                    Edit
                                </Link>
                                <button type="button" class="font-medium text-red-700 underline" @click="destroy(quiz)">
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
