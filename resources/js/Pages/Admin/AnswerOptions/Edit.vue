<script setup>
import Checkbox from '@/Components/Checkbox.vue';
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
    option: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    option_text: props.option.option_text || '',
    is_correct: props.option.is_correct || false,
    order_index: props.option.order_index || '0',
});

const submit = () => {
    form.patch(route('admin.answer-options.update', props.option.id));
};
</script>

<template>
    <Head title="Edit Answer Option" />

    <section class="max-w-3xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">{{ option.question.quiz.title }}</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit answer option</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ option.question.question_text }}</p>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="option_text" value="Option / answer" />
                <textarea id="option_text" v-model="form.option_text" rows="4" required autofocus class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.option_text" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="order_index" value="Order" />
                    <TextInput id="order_index" v-model="form.order_index" type="number" min="0" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.order_index" />
                </div>
                <label class="flex items-center pt-6">
                    <Checkbox name="is_correct" v-model:checked="form.is_correct" />
                    <span class="ms-2 text-sm text-zinc-600">Correct answer</span>
                </label>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.questions.show', option.question.id)" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
