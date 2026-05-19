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
    topic: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    title: props.topic.title || '',
    description: props.topic.description || '',
});

const submit = () => {
    form.patch(route('admin.topics.update', props.topic.id));
};
</script>

<template>
    <Head title="Edit Topic" />

    <section class="max-w-2xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Workshop knowledge base</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit topic</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="title" value="Title" />
                <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.title" />
            </div>

            <div>
                <InputLabel for="description" value="Description" />
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="5"
                    class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                ></textarea>
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.topics.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
