<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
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
    questionTypeOptions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    question_text: props.question.question_text || '',
    question_type: props.question.question_type || 'single_choice',
    points: props.question.points || '1',
    order_index: props.question.order_index || '0',
});

const submit = () => {
    form.patch(route('admin.questions.update', props.question.id));
};
</script>

<template>
    <Head title="Edit Question" />

    <section class="max-w-3xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">{{ question.quiz.title }}</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit question</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="question_text" value="Question" />
                <textarea id="question_text" v-model="form.question_text" rows="5" required autofocus class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.question_text" />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="question_type" value="Question type" />
                    <select id="question_type" v-model="form.question_type" required class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option v-for="type in questionTypeOptions" :key="type.value" :value="type.value">{{ type.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.question_type" />
                </div>
                <div>
                    <InputLabel for="points" value="Points" />
                    <TextInput id="points" v-model="form.points" type="number" min="0" step="0.01" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.points" />
                </div>
                <div>
                    <InputLabel for="order_index" value="Order" />
                    <TextInput id="order_index" v-model="form.order_index" type="number" min="0" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.order_index" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.questions.show', question.id)" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
