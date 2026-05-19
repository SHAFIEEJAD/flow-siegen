<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    questions: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const typeLabel = (type) => ({
    boolean: 'Boolean',
    range: 'Range',
    text: 'Text',
}[type] || 'Question');

const destroy = (question) => {
    deleteForm.delete(route('admin.feedback-questions.destroy', question.id));
};
</script>

<template>
    <Head title="Feedback Questions" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Dynamic feedback</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Feedback questions</h1>
            </div>
            <Link :href="route('admin.feedback-questions.create')" class="inline-flex w-fit items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                Add question
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Question</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Range</th>
                        <th class="px-4 py-3 font-medium">Usage</th>
                        <th class="px-4 py-3 font-medium">Created by</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="question in questions" :key="question.id">
                        <td class="max-w-lg px-4 py-3">
                            <p class="font-medium text-zinc-950">{{ question.title }}</p>
                            <p class="mt-1 text-zinc-600">{{ question.description || 'No description yet' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700">
                                {{ typeLabel(question.question_type) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            <span v-if="question.question_type === 'range'">
                                {{ question.range_min }} to {{ question.range_max }}
                            </span>
                            <span v-else>Not applicable</span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ question.workshops_count }} workshops, {{ question.dynamic_answers_count }} answers
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ question.creator?.name || 'System' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.feedback-questions.edit', question.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                                    Edit
                                </Link>
                                <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroy(question)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="questions.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No feedback questions yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
