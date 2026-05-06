<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    organizations: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const typeLabel = (type) => ({
    school: 'School',
    university: 'University',
    company: 'Company',
    nonprofit: 'Nonprofit',
    community: 'Community partner',
    public_institution: 'Public institution',
}[type] || type || '—');

const destroy = (organization) => {
    deleteForm.delete(route('admin.organizations.destroy', organization.id));
};
</script>

<template>
    <Head title="Organizations" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Partners</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Organizations</h1>
            </div>
            <Link :href="route('admin.organizations.create')" class="w-fit rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white">
                Add organization
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Location</th>
                        <th class="px-4 py-3 font-medium">Contact</th>
                        <th class="px-4 py-3 font-medium">Workshops</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="organization in organizations" :key="organization.id">
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-950">{{ organization.name }}</p>
                            <p class="mt-1 text-xs text-zinc-500">{{ organization.email || organization.phone || 'No main contact' }}</p>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ typeLabel(organization.type) }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ organization.location || '—' }}</td>
                        <td class="px-4 py-3 text-zinc-600">
                            <p>{{ organization.contact_person_name || '—' }}</p>
                            <p class="text-xs text-zinc-500">{{ organization.contact_person_email || organization.contact_person_phone || '' }}</p>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ organization.workshops_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.organizations.edit', organization.id)" class="font-medium text-teal-700 underline">
                                    Edit
                                </Link>
                                <button type="button" class="font-medium text-red-700 underline" @click="destroy(organization)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="organizations.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No organizations yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
