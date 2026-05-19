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
    curriculum: {
        type: Object,
        required: true,
    },
    topics: {
        type: Array,
        default: () => [],
    },
    difficultyOptions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    title: props.curriculum.title || '',
    description: props.curriculum.description || '',
    target_age_min: props.curriculum.target_age_min || '',
    target_age_max: props.curriculum.target_age_max || '',
    material_type: props.curriculum.material_type || '',
    material_link: props.curriculum.material_link || '',
    file: null,
    is_file_based: props.curriculum.is_file_based,
    difficulty_level: props.curriculum.difficulty_level || '',
    estimated_duration: props.curriculum.estimated_duration || '',
    is_pre_workshop: props.curriculum.is_pre_workshop,
    is_post_workshop: props.curriculum.is_post_workshop,
    version: props.curriculum.version || '1.0',
    topic_ids: props.curriculum.topic_ids || [],
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'patch',
    })).post(route('admin.curricula.update', props.curriculum.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Edit Curriculum" />

    <section class="max-w-3xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Learning material</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit curriculum</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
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

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="target_age_min" value="Minimum age" />
                    <TextInput id="target_age_min" v-model="form.target_age_min" type="number" min="0" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.target_age_min" />
                </div>
                <div>
                    <InputLabel for="target_age_max" value="Maximum age" />
                    <TextInput id="target_age_max" v-model="form.target_age_max" type="number" min="0" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.target_age_max" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="difficulty_level" value="Difficulty" />
                    <select id="difficulty_level" v-model="form.difficulty_level" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select level</option>
                        <option v-for="difficulty in difficultyOptions" :key="difficulty.value" :value="difficulty.value">
                            {{ difficulty.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.difficulty_level" />
                </div>
                <div>
                    <InputLabel for="estimated_duration" value="Duration minutes" />
                    <TextInput id="estimated_duration" v-model="form.estimated_duration" type="number" min="0" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.estimated_duration" />
                </div>
                <div>
                    <InputLabel for="version" value="Version" />
                    <TextInput id="version" v-model="form.version" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.version" />
                </div>
            </div>

            <div>
                <InputLabel value="Topics" />
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <label v-for="topic in topics" :key="topic.id" class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                        <Checkbox :value="topic.id" v-model:checked="form.topic_ids" />
                        <span class="ms-2 text-sm text-zinc-700">{{ topic.title }}</span>
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.topic_ids" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex items-center">
                    <Checkbox name="is_pre_workshop" v-model:checked="form.is_pre_workshop" />
                    <span class="ms-2 text-sm text-zinc-600">Pre-workshop material</span>
                </label>
                <label class="flex items-center">
                    <Checkbox name="is_post_workshop" v-model:checked="form.is_post_workshop" />
                    <span class="ms-2 text-sm text-zinc-600">Post-workshop material</span>
                </label>
            </div>

            <div class="rounded-md border border-zinc-200 p-4">
                <label class="flex items-center">
                    <Checkbox name="is_file_based" v-model:checked="form.is_file_based" />
                    <span class="ms-2 text-sm font-medium text-zinc-700">Store curriculum file in the system</span>
                </label>

                <div v-if="curriculum.file_url" class="mt-4 rounded-md bg-zinc-50 p-3 text-sm text-zinc-600">
                    Current file:
                    <a :href="curriculum.file_url" target="_blank" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100">
                        {{ curriculum.file_name }}
                    </a>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="material_type" value="Material type" />
                        <TextInput id="material_type" v-model="form.material_type" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.material_type" />
                    </div>
                    <div v-if="!form.is_file_based">
                        <InputLabel for="material_link" value="Material link" />
                        <TextInput id="material_link" v-model="form.material_link" type="url" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.material_link" />
                    </div>
                    <div v-else>
                        <InputLabel for="file" value="Replace curriculum file" />
                        <input id="file" type="file" class="mt-1 block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-900 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white" @input="form.file = $event.target.files[0]" />
                        <InputError class="mt-2" :message="form.errors.file" />
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.curricula.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
