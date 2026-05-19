<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    quiz: {
        type: Object,
        required: true,
    },
    questions: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const destroyQuestion = (question) => {
    deleteForm.delete(route('admin.questions.destroy', question.id));
};
</script>

<template>
    <Head :title="quiz.title" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">{{ quiz.curriculum?.title }}<template v-if="quiz.curriculum?.version"> v{{ quiz.curriculum.version }}</template></p>
                <h1 class="text-2xl font-semibold text-zinc-950">{{ quiz.title }}</h1>
                <p v-if="quiz.description" class="mt-2 max-w-3xl text-sm text-zinc-600">{{ quiz.description }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('admin.quizzes.edit', quiz.id)" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Edit quiz
                </Link>
                <Link :href="route('admin.quizzes.questions.create', quiz.id)" class="inline-flex items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                    Add question
                </Link>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-zinc-500">Type</p>
                <p class="mt-1 text-sm font-semibold text-zinc-950">{{ quiz.quiz_type || 'Not set' }}</p>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-zinc-500">Score range</p>
                <p class="mt-1 text-sm font-semibold text-zinc-950">{{ quiz.min_score || 0 }} / {{ quiz.max_score || 'Not set' }}</p>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-zinc-500">Questions</p>
                <p class="mt-1 text-sm font-semibold text-zinc-950">{{ questions.length }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Order</th>
                        <th class="px-4 py-3 font-medium">Question</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Points</th>
                        <th class="px-4 py-3 font-medium">Options</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="question in questions" :key="question.id">
                        <td class="px-4 py-3 text-zinc-600">{{ question.order_index }}</td>
                        <td class="px-4 py-3">
                            <Link :href="route('admin.questions.show', question.id)" class="font-semibold text-zinc-950 transition hover:text-teal-800">
                                {{ question.question_text }}
                            </Link>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ question.question_type }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ question.points }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ question.answer_options_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.questions.show', question.id)" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100">
                                    Open
                                </Link>
                                <Link :href="route('admin.questions.edit', question.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                                    Edit
                                </Link>
                                <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroyQuestion(question)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="questions.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No questions yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
