<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    username: '',
    age: '',
    occupation: '',
    highest_education: '',
    is_student: false,
    school_type: '',
});

const submit = () => {
    form.post(route('participant.guest.store'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Guest participant" />

        <div class="mb-6">
            <p class="text-sm font-medium text-teal-700">Guest participant</p>
            <h1 class="mt-1 text-2xl font-semibold text-zinc-950">
                Join the workshop without an account
            </h1>
            <p class="mt-2 text-sm text-zinc-600">
                This creates a temporary participant record for feedback, quizzes, attendance, and equipment reports.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="username" value="Display name" />
                <TextInput id="username" v-model="form.username" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.username" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="age" value="Age" />
                    <TextInput id="age" v-model="form.age" type="number" min="6" max="120" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.age" />
                </div>

                <div>
                    <InputLabel for="occupation" value="Occupation" />
                    <TextInput id="occupation" v-model="form.occupation" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.occupation" />
                </div>
            </div>

            <div>
                <InputLabel for="highest_education" value="Highest education" />
                <TextInput id="highest_education" v-model="form.highest_education" class="mt-1 block w-full" />
                <InputError class="mt-2" :message="form.errors.highest_education" />
            </div>

            <label class="flex items-center">
                <Checkbox name="is_student" v-model:checked="form.is_student" />
                <span class="ms-2 text-sm text-zinc-600">I am a student</span>
            </label>

            <div>
                <InputLabel for="school_type" value="School type" />
                <TextInput id="school_type" v-model="form.school_type" class="mt-1 block w-full" />
                <InputError class="mt-2" :message="form.errors.school_type" />
            </div>

            <div class="flex items-center justify-between pt-2">
                <Link :href="route('participant.login')" class="inline-flex items-center rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    I already have an account
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Continue
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
