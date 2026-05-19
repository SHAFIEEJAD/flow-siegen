<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AdminLayout,
});

defineProps({
    badges: {
        type: Array,
        default: () => [],
    },
});

const deleteForm = useForm({});

const destroy = (badge) => {
    deleteForm.delete(route('admin.badges.destroy', badge.id));
};
</script>

<template>
    <Head title="Badges" />

    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-teal-700">Learning recognition</p>
                <h1 class="text-2xl font-semibold text-zinc-950">Badges</h1>
            </div>
            <Link :href="route('admin.badges.create')" class="inline-flex w-fit items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">
                Add badge
            </Link>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <article v-for="badge in badges" :key="badge.id" class="rounded-lg border border-zinc-200 bg-white p-4">
                <div class="flex gap-4">
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50">
                        <img v-if="badge.image_url" :src="badge.image_url" :alt="badge.title" class="h-full w-full object-cover" />
                        <span v-else class="text-xl font-semibold text-teal-700">
                            {{ badge.title.slice(0, 2).toUpperCase() }}
                        </span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="font-semibold text-zinc-950">{{ badge.title }}</h2>
                            <span class="rounded-full bg-teal-50 px-2 py-1 text-xs font-medium text-teal-700">
                                {{ badge.points }} pts
                            </span>
                        </div>
                        <p class="mt-2 line-clamp-2 text-sm text-zinc-600">
                            {{ badge.description || 'No description yet' }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 text-sm">
                    <span class="text-zinc-500">
                        {{ badge.is_workshop_badge ? 'Workshop badge' : 'General badge' }}
                    </span>
                    <div class="flex gap-3">
                        <Link :href="route('admin.badges.edit', badge.id)" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 shadow-sm transition hover:border-amber-300 hover:bg-amber-100">
                            Edit
                        </Link>
                        <button type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:border-red-300 hover:bg-red-100" @click="destroy(badge)">
                            Delete
                        </button>
                    </div>
                </div>
            </article>

            <div v-if="badges.length === 0" class="rounded-lg border border-dashed border-zinc-300 bg-white p-8 text-center text-sm text-zinc-500 md:col-span-2 xl:col-span-3">
                No badges yet.
            </div>
        </div>
    </section>
</template>
