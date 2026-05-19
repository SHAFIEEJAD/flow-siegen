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

defineProps({
    typeOptions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    name: '',
    type: '',
    address: '',
    location: '',
    contact_person_name: '',
    contact_person_email: '',
    contact_person_phone: '',
    phone: '',
    email: '',
});

const submit = () => {
    form.post(route('admin.organizations.store'));
};
</script>

<template>
    <Head title="Add Organization" />

    <section class="max-w-3xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Partners</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Add organization</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Name" />
                <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="type" value="Type" />
                    <select id="type" v-model="form.type" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select type</option>
                        <option v-for="type in typeOptions" :key="type.value" :value="type.value">
                            {{ type.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.type" />
                </div>
                <div>
                    <InputLabel for="location" value="Location" />
                    <TextInput id="location" v-model="form.location" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.location" />
                </div>
            </div>

            <div>
                <InputLabel for="address" value="Address" />
                <textarea id="address" v-model="form.address" rows="3" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.address" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="email" value="Organization email" />
                    <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>
                <div>
                    <InputLabel for="phone" value="Organization phone" />
                    <TextInput id="phone" v-model="form.phone" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
            </div>

            <div class="border-t border-zinc-100 pt-4">
                <h2 class="text-sm font-semibold text-zinc-950">Primary contact</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-3">
                    <div>
                        <InputLabel for="contact_person_name" value="Name" />
                        <TextInput id="contact_person_name" v-model="form.contact_person_name" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.contact_person_name" />
                    </div>
                    <div>
                        <InputLabel for="contact_person_email" value="Email" />
                        <TextInput id="contact_person_email" v-model="form.contact_person_email" type="email" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.contact_person_email" />
                    </div>
                    <div>
                        <InputLabel for="contact_person_phone" value="Phone" />
                        <TextInput id="contact_person_phone" v-model="form.contact_person_phone" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.contact_person_phone" />
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.organizations.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Create
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
