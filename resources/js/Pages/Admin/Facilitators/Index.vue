<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    users: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Super admin</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Staff user management</h1>
            </div>
            <Link :href="route('admin.facilitators.create')" class="w-fit rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white">
                Add staff user
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Role</th>
                        <th class="px-4 py-3 font-medium">Topics</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-for="user in users" :key="user.id">
                        <td class="px-4 py-3 font-medium text-zinc-950">
                            {{ user.name || [user.first_name, user.last_name].filter(Boolean).join(' ') }}
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ user.email }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="user.type === 'super_admin' ? 'bg-zinc-900 text-white' : 'bg-teal-50 text-teal-700'">
                                {{ user.type === 'super_admin' ? 'Super admin' : 'Facilitator' }}
                            </span>
                        </td>
                        <td class="max-w-xs px-4 py-3 text-zinc-600">
                            <span v-if="user.facilitator_topics?.length" class="line-clamp-2">
                                {{ user.facilitator_topics.map((topic) => topic.title).join(', ') }}
                            </span>
                            <span v-else>—</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="user.is_active ? 'bg-teal-50 text-teal-700' : 'bg-zinc-100 text-zinc-500'">
                                {{ user.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="route('admin.facilitators.edit', user.id)" class="font-medium text-teal-700 underline">
                                Edit
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="users.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">
                            No staff users yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
