<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    question: {
        type: Object,
        required: true,
    },
    options: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const destroyOption = (option) => {
    deleteForm.delete(route('admin.answer-options.destroy', option.id));
};
</script>

<template>
    <Head title="Question Options" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">
                    <Link :href="route('admin.quizzes.show', question.quiz.id)" class="inline-flex rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100">{{ question.quiz.title }}</Link>
                </p>
                <h1 class="max-w-4xl text-2xl font-semibold text-zinc-950">{{ question.question_text }}</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('admin.questions.edit', question.id)" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Edit question
                </Link>
                <Link :href="route('admin.questions.answer-options.create', question.id)" class="inline-flex items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                    Add option
                </Link>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-zinc-500">Type</p>
                <p class="mt-1 text-sm font-semibold text-zinc-950">{{ question.question_type }}</p>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-zinc-500">Points</p>
                <p class="mt-1 text-sm font-semibold text-zinc-950">{{ question.points }}</p>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-zinc-500">Options</p>
                <p class="mt-1 text-sm font-semibold text-zinc-950">{{ options.length }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Order</th>
                        <th class="px-4 py-3 font-medium">Option / answer</th>
                        <th class="px-4 py-3 font-medium">Correct</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="option in options" :key="option.id">
                        <td class="px-4 py-3 text-zinc-600">{{ option.order_index }}</td>
                        <td class="px-4 py-3 font-medium text-zinc-950">{{ option.option_text }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="option.is_correct ? 'bg-teal-100 text-teal-800' : 'bg-zinc-100 text-zinc-600'">
                                {{ option.is_correct ? 'Yes' : 'No' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.answer-options.edit', option.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                                    Edit
                                </Link>
                                <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroyOption(option)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="options.length === 0">
                        <td colspan="4" class="px-4 py-8 text-center text-zinc-500">
                            No options yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
