<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

defineOptions({
    layout: AdminLayout,
});

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    options: {
        type: Object,
        default: () => ({
            actions: [],
            statuses: [],
            source_types: [],
        }),
    },
});

const form = reactive({
    action: props.filters.action || '',
    status: props.filters.status || '',
    source_type: props.filters.source_type || '',
    search: props.filters.search || '',
});

const expandedLogId = ref(null);

const statusClass = (status) => ({
    started: 'bg-sky-100 text-sky-800',
    success: 'bg-teal-100 text-teal-800',
    failed: 'bg-red-100 text-red-800',
    cached: 'bg-zinc-100 text-zinc-700',
}[status] || 'bg-zinc-100 text-zinc-700');

const submitFilters = () => {
    router.get(route('admin.system-logs.index'), form, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const clearFilters = () => {
    form.action = '';
    form.status = '';
    form.source_type = '';
    form.search = '';
    submitFilters();
};

const toggleDetails = (log) => {
    expandedLogId.value = expandedLogId.value === log.id ? null : log.id;
};

const formatJson = (value) => {
    if (value === null || value === undefined) {
        return '—';
    }

    return JSON.stringify(value, null, 2);
};

const hasActiveFilters = computed(() => Object.values(form).some((value) => value !== ''));
</script>

<template>
    <Head title="System Logs" />

    <section class="space-y-5">
        <div>
            <p class="text-sm font-medium text-teal-700">Observability</p>
            <h1 class="text-2xl font-semibold text-zinc-950">System Logs</h1>
            <p class="mt-1 max-w-3xl text-sm text-zinc-500">
                Recent structured logs for NLP actions, cached summaries, responses, and failures.
            </p>
        </div>

        <form class="grid gap-3 rounded-lg border border-zinc-200 bg-white p-4 md:grid-cols-5" @submit.prevent="submitFilters">
            <label class="space-y-1">
                <span class="text-xs font-medium text-zinc-500">Action</span>
                <select v-model="form.action" class="w-full rounded-md border-zinc-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                    <option value="">All actions</option>
                    <option v-for="action in options.actions" :key="action" :value="action">{{ action }}</option>
                </select>
            </label>

            <label class="space-y-1">
                <span class="text-xs font-medium text-zinc-500">Status</span>
                <select v-model="form.status" class="w-full rounded-md border-zinc-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                    <option value="">All statuses</option>
                    <option v-for="status in options.statuses" :key="status" :value="status">{{ status }}</option>
                </select>
            </label>

            <label class="space-y-1">
                <span class="text-xs font-medium text-zinc-500">Source</span>
                <select v-model="form.source_type" class="w-full rounded-md border-zinc-300 text-sm focus:border-teal-700 focus:ring-teal-700">
                    <option value="">All sources</option>
                    <option v-for="sourceType in options.source_types" :key="sourceType" :value="sourceType">{{ sourceType }}</option>
                </select>
            </label>

            <label class="space-y-1 md:col-span-2">
                <span class="text-xs font-medium text-zinc-500">Search</span>
                <div class="flex gap-2">
                    <input
                        v-model="form.search"
                        type="search"
                        class="min-w-0 flex-1 rounded-md border-zinc-300 text-sm focus:border-teal-700 focus:ring-teal-700"
                        placeholder="Action, error, source id..."
                    >
                    <button type="submit" class="inline-flex items-center rounded-md bg-zinc-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800">Filter</button>
                    <button v-if="hasActiveFilters" type="button" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm transition hover:border-teal-300 hover:text-teal-800" @click="clearFilters">
                        Clear
                    </button>
                </div>
            </label>
        </form>

        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Time</th>
                            <th class="px-4 py-3 font-medium">Action</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Source</th>
                            <th class="px-4 py-3 font-medium">User</th>
                            <th class="px-4 py-3 font-medium">Duration</th>
                            <th class="px-4 py-3 font-medium">Error</th>
                            <th class="px-4 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <template v-for="log in logs.data" :key="log.id">
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-zinc-600">{{ log.created_at_display }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-zinc-950">{{ log.action }}</p>
                                    <p class="text-xs text-zinc-500">#{{ log.id }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-medium" :class="statusClass(log.status)">
                                        {{ log.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-zinc-600">
                                    <p>{{ log.source_type || '—' }}</p>
                                    <p v-if="log.source_id" class="text-xs text-zinc-500">ID {{ log.source_id }}</p>
                                </td>
                                <td class="px-4 py-3 text-zinc-600">
                                    <p>{{ log.user?.name || 'System' }}</p>
                                    <p v-if="log.user?.email" class="text-xs text-zinc-500">{{ log.user.email }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-zinc-600">
                                    {{ log.duration_ms === null ? '—' : `${log.duration_ms} ms` }}
                                </td>
                                <td class="max-w-xs px-4 py-3 text-zinc-600">
                                    <p class="line-clamp-2">{{ log.error_message || '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 shadow-sm transition hover:border-sky-300 hover:bg-sky-100" @click="toggleDetails(log)">
                                        {{ expandedLogId === log.id ? 'Hide' : 'Details' }}
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="expandedLogId === log.id" class="bg-zinc-50">
                                <td colspan="8" class="px-4 py-4">
                                    <div class="grid gap-3 lg:grid-cols-2">
                                        <div class="rounded-md border border-zinc-200 bg-white p-3">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Request</p>
                                            <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap rounded-md bg-zinc-950 p-3 text-xs text-zinc-50">{{ formatJson(log.request_json) }}</pre>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 bg-white p-3">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Response</p>
                                            <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap rounded-md bg-zinc-950 p-3 text-xs text-zinc-50">{{ formatJson(log.response_json) }}</pre>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 bg-white p-3">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Error</p>
                                            <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap rounded-md bg-zinc-950 p-3 text-xs text-zinc-50">{{ formatJson(log.error_json) }}</pre>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 bg-white p-3">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Metadata</p>
                                            <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap rounded-md bg-zinc-950 p-3 text-xs text-zinc-50">{{ formatJson(log.metadata_json) }}</pre>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-zinc-500">
                                No system logs found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="logs.links?.length > 3" class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 px-4 py-3 text-sm">
                <p class="text-zinc-500">
                    Showing {{ logs.from || 0 }}-{{ logs.to || 0 }} of {{ logs.total || 0 }}
                </p>
                <div class="flex flex-wrap gap-1">
                    <Link
                        v-for="link in logs.links"
                        :key="`${link.label}-${link.url}`"
                        :href="link.url || '#'"
                        class="rounded-md border px-3 py-1.5"
                        :class="[
                            link.active ? 'border-teal-700 bg-teal-700 text-white' : 'border-zinc-300 text-zinc-700 hover:border-teal-700 hover:text-teal-800',
                            !link.url ? 'pointer-events-none opacity-40' : '',
                        ]"
                        preserve-scroll
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
