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
    equipment: {
        type: Object,
        required: true,
    },
    statusOptions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    name: props.equipment.name || '',
    type: props.equipment.type || '',
    model: props.equipment.model || '',
    status: props.equipment.status || 'available',
    location: props.equipment.location || '',
    last_maintenance_date: props.equipment.last_maintenance_date || '',
    notes: props.equipment.notes || '',
});

const submit = () => {
    form.patch(route('admin.equipment.update', props.equipment.id));
};
</script>

<template>
    <Head title="Edit Equipment" />

    <section class="max-w-2xl space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Inventory</p>
            <h1 class="text-2xl font-semibold text-zinc-950">Edit equipment</h1>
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
                    <TextInput id="type" v-model="form.type" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.type" />
                </div>
                <div>
                    <InputLabel for="model" value="Model" />
                    <TextInput id="model" v-model="form.model" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.model" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="status" value="Status" />
                    <select id="status" v-model="form.status" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        <option v-for="status in statusOptions" :key="status.value" :value="status.value">
                            {{ status.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>
                <div>
                    <InputLabel for="last_maintenance_date" value="Last maintenance date" />
                    <TextInput id="last_maintenance_date" v-model="form.last_maintenance_date" type="date" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.last_maintenance_date" />
                </div>
            </div>

            <div>
                <InputLabel for="location" value="Location" />
                <TextInput id="location" v-model="form.location" class="mt-1 block w-full" />
                <InputError class="mt-2" :message="form.errors.location" />
            </div>

            <div>
                <InputLabel for="notes" value="Notes" />
                <textarea id="notes" v-model="form.notes" rows="5" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <Link :href="route('admin.equipment.index')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800">
                    Cancel
                </Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Save
                </PrimaryButton>
            </div>
        </form>
    </section>
</template>
