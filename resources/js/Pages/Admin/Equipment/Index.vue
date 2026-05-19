<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    equipment: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const statusLabel = (status) => ({
    available: 'Available',
    in_use: 'In use',
    maintenance: 'Maintenance',
    out_of_service: 'Out of service',
}[status] || status);

const statusClass = (status) => ({
    available: 'bg-teal-50 text-teal-700',
    in_use: 'bg-sky-50 text-sky-700',
    maintenance: 'bg-amber-50 text-amber-700',
    out_of_service: 'bg-red-50 text-red-700',
}[status] || 'bg-zinc-100 text-zinc-600');

const destroy = (item) => {
    deleteForm.delete(route('admin.equipment.destroy', item.id));
};
</script>

<template>
    <Head title="Equipment" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Inventory</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Equipment</h1>
            </div>
            <Link :href="route('admin.equipment.create')" class="inline-flex w-fit items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                Add equipment
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Model</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Location</th>
                        <th class="px-4 py-3 font-medium">Maintenance</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="item in equipment" :key="item.id">
                        <td class="px-4 py-3 font-medium text-zinc-950">{{ item.name }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ item.type || '—' }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ item.model || '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="statusClass(item.status)">
                                {{ statusLabel(item.status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ item.location || '—' }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ item.last_maintenance_date || '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('admin.equipment.edit', item.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                                    Edit
                                </Link>
                                <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroy(item)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="equipment.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-zinc-500">
                            No equipment yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
