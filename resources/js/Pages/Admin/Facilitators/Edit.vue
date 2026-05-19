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
    facilitator: {
        type: Object,
        required: true,
    },
    topics: {
        type: Array,
        default: () => [],
    },
    roleOptions: {
        type: Array,
        default: () => [],
    },
    experienceLevelOptions: {
        type: Array,
        default: () => [],
    },
});

const existingTopicAssignments = new Map(
    (props.facilitator.topic_assignments || []).map((assignment) => [
        assignment.topic_id,
        assignment,
    ]),
);

const form = useForm({
    first_name: props.facilitator.first_name || '',
    last_name: props.facilitator.last_name || '',
    name: props.facilitator.name || '',
    email: props.facilitator.email || '',
    phone: props.facilitator.phone || '',
    type: props.facilitator.type || 'facilitator',
    joining_date: props.facilitator.joining_date || '',
    languages: Array.isArray(props.facilitator.languages) ? props.facilitator.languages.join(', ') : '',
    experience_level: props.facilitator.experience_level || '',
    topic_assignments: props.topics.map((topic) => {
        const existingAssignment = existingTopicAssignments.get(topic.id);

        return {
            topic_id: topic.id,
            selected: existingAssignment?.selected || false,
            experience_level: existingAssignment?.experience_level || '',
        };
    }),
    password: '',
    password_confirmation: '',
    is_active: props.facilitator.is_active,
});

const submit = () => {
    form.patch(route('admin.facilitators.update', props.facilitator.id), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const destroy = () => {
    form.delete(route('admin.facilitators.destroy', props.facilitator.id));
};
</script>

<template>
    <Head title="Edit Staff User" />

    <section class="max-w-2xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Super admin</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit staff user</h1>
        </div>

        <form class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="first_name" value="First name" />
                    <TextInput id="first_name" v-model="form.first_name" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.first_name" />
                </div>
                <div>
                    <InputLabel for="last_name" value="Last name" />
                    <TextInput id="last_name" v-model="form.last_name" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>
            </div>

            <div>
                <InputLabel for="name" value="Display name" />
                <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="type" value="Role" />
                    <select
                        id="type"
                        v-model="form.type"
                        class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                    >
                        <option v-for="role in roleOptions" :key="role.value" :value="role.value">
                            {{ role.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.type" />
                </div>

                <div>
                    <InputLabel for="joining_date" value="Joining date" />
                    <TextInput id="joining_date" v-model="form.joining_date" type="date" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.joining_date" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="email" value="Email" />
                    <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>
                <div>
                    <InputLabel for="phone" value="Phone" />
                    <TextInput id="phone" v-model="form.phone" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="experience_level" value="Experience level" />
                    <TextInput id="experience_level" v-model="form.experience_level" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.experience_level" />
                </div>

                <div>
                    <InputLabel for="languages" value="Languages" />
                    <TextInput id="languages" v-model="form.languages" class="mt-1 block w-full" placeholder="German, English" />
                    <InputError class="mt-2" :message="form.errors.languages" />
                </div>
            </div>

            <div v-if="form.type === 'facilitator'">
                <InputLabel value="Topics and experience" />
                <div class="mt-2 overflow-hidden rounded-md border border-zinc-200">
                    <div
                        v-for="(assignment, index) in form.topic_assignments"
                        :key="assignment.topic_id"
                        class="grid gap-3 border-b border-zinc-100 px-3 py-3 last:border-b-0 sm:grid-cols-[minmax(0,1fr)_12rem] sm:items-center"
                    >
                        <label class="flex items-center gap-3">
                            <Checkbox v-model:checked="assignment.selected" />
                            <span class="text-sm font-medium text-zinc-800">
                                {{ topics.find((topic) => topic.id === assignment.topic_id)?.title }}
                            </span>
                        </label>

                        <select
                            v-model="assignment.experience_level"
                            class="w-full rounded-md border-zinc-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-zinc-50 disabled:text-zinc-400"
                            :disabled="!assignment.selected"
                        >
                            <option value="">Experience level</option>
                            <option v-for="level in experienceLevelOptions" :key="level.value" :value="level.value">
                                {{ level.label }}
                            </option>
                        </select>

                        <InputError class="sm:col-span-2" :message="form.errors[`topic_assignments.${index}.experience_level`]" />
                    </div>
                </div>
                <InputError class="mt-2" :message="form.errors.topic_assignments" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="password" value="New password" />
                    <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.password" />
                </div>
                <div>
                    <InputLabel for="password_confirmation" value="Confirm new password" />
                    <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1 block w-full" />
                </div>
            </div>

            <label class="flex items-center">
                <Checkbox name="is_active" v-model:checked="form.is_active" />
                <span class="ms-2 text-sm text-zinc-600">Active account</span>
            </label>

            <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                <button type="button" class="w-fit rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroy">
                    Delete
                </button>
                <div class="flex justify-end gap-3">
                    <Link :href="route('admin.facilitators.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                        Cancel
                    </Link>
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Save
                    </PrimaryButton>
                </div>
            </div>
        </form>
    </section>
</template>
