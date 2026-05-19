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
    title: props.question.title || '',
    description: props.question.description || '',
    question_type: props.question.question_type || 'range',
    range_min: props.question.range_min || 1,
    range_max: props.question.range_max || 5,
});

const submit = () => {
    form.patch(route('admin.feedback-questions.update', props.question.id));
};
</script>

<template>
    <Head title="Edit Feedback Question" />

    <section class="max-w-2xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Dynamic feedback</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit feedback question</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="title" value="Question" />
                <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.title" />
            </div>

            <div>
                <InputLabel for="description" value="Description" />
                <textarea id="description" v-model="form.description" rows="4" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div>
                <InputLabel for="question_type" value="Question type" />
                <select id="question_type" v-model="form.question_type" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                    <option v-for="type in questionTypeOptions" :key="type.value" :value="type.value">
                        {{ type.label }}
                    </option>
                </select>
                <InputError class="mt-2" :message="form.errors.question_type" />
            </div>

            <div v-if="form.question_type === 'range'" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="range_min" value="Minimum value" />
                    <TextInput id="range_min" v-model="form.range_min" type="number" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.range_min" />
                </div>
                <div>
                    <InputLabel for="range_max" value="Maximum value" />
                    <TextInput id="range_max" v-model="form.range_max" type="number" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.range_max" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.feedback-questions.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
