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
    quiz: {
        type: Object,
        required: true,
    },
    curricula: {
        type: Array,
        default: () => [],
    },
    quizTypeOptions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    curriculum_id: props.quiz.curriculum_id || '',
    title: props.quiz.title || '',
    description: props.quiz.description || '',
    quiz_type: props.quiz.quiz_type || '',
    min_score: props.quiz.min_score || '',
    max_score: props.quiz.max_score || '',
});

const curriculumLabel = (curriculum) => curriculum.version
    ? `${curriculum.title} v${curriculum.version}`
    : curriculum.title;

const submit = () => {
    form.patch(route('admin.quizzes.update', props.quiz.id));
};
</script>

<template>
    <Head title="Edit Quiz" />

    <section class="max-w-3xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Learning assessment</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit quiz</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="curriculum_id" value="Curriculum" />
                <select id="curriculum_id" v-model="form.curriculum_id" required class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select curriculum</option>
                    <option v-for="curriculum in curricula" :key="curriculum.id" :value="curriculum.id">
                        {{ curriculumLabel(curriculum) }}
                    </option>
                </select>
                <InputError class="mt-2" :message="form.errors.curriculum_id" />
            </div>

            <div>
                <InputLabel for="title" value="Title" />
                <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.title" />
            </div>

            <div>
                <InputLabel for="description" value="Description" />
                <textarea id="description" v-model="form.description" rows="4" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="quiz_type" value="Quiz type" />
                    <select id="quiz_type" v-model="form.quiz_type" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select type</option>
                        <option v-for="type in quizTypeOptions" :key="type.value" :value="type.value">{{ type.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.quiz_type" />
                </div>
                <div>
                    <InputLabel for="min_score" value="Minimum score" />
                    <TextInput id="min_score" v-model="form.min_score" type="number" min="0" step="0.01" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.min_score" />
                </div>
                <div>
                    <InputLabel for="max_score" value="Maximum score" />
                    <TextInput id="max_score" v-model="form.max_score" type="number" min="0" step="0.01" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.max_score" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.quizzes.show', quiz.id)" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
