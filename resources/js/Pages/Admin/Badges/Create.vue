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

const form = useForm({
    title: '',
    description: '',
    image: null,
    is_workshop_badge: true,
    points: 0,
});

const submit = () => {
    form.post(route('admin.badges.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Add Badge" />

    <section class="max-w-2xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Learning recognition</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Add badge</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="title" value="Title" />
                <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.title" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="points" value="Points" />
                    <TextInput id="points" v-model="form.points" type="number" min="0" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.points" />
                </div>

                <label class="mt-6 flex items-center">
                    <Checkbox name="is_workshop_badge" v-model:checked="form.is_workshop_badge" />
                    <span class="ms-2 text-sm text-zinc-600">Workshop badge</span>
                </label>
            </div>

            <div>
                <InputLabel for="image" value="Badge image" />
                <input
                    id="image"
                    type="file"
                    accept="image/*"
                    class="mt-1 block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-900 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white"
                    @input="form.image = $event.target.files[0]"
                />
                <InputError class="mt-2" :message="form.errors.image" />
            </div>

            <div>
                <InputLabel for="description" value="Description" />
                <textarea id="description" v-model="form.description" rows="5" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.badges.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Create
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
