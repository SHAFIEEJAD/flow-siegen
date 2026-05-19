<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const navigation = [
    { label: 'Dashboard', href: '/admin/dashboard' },
    { label: 'Workshops', href: '/admin/workshops' },
    { label: 'Organizations', href: '/admin/organizations' },
    { label: 'Participants', href: '/admin/participants' },
    { label: 'Attendance', href: '/admin/attendance' },
    { label: 'Topics', href: '/admin/topics' },
    { label: 'Curricula', href: '/admin/curricula' },
    { label: 'Feedback', href: '/admin/feedback' },
    { label: 'Feedback questions', href: '/admin/feedback-questions' },
    { label: 'Quizzes', href: '/admin/quizzes' },
    { label: 'Equipment', href: '/admin/equipment' },
    { label: 'Badges', href: '/admin/badges' },
    { label: 'Reports', href: '/admin/reports' },
    { label: 'System Logs', href: '/admin/system-logs', requiresSuperAdmin: true },
    { label: 'Staff users', href: '/admin/facilitators', requiresSuperAdmin: true },
];

const page = usePage();
const isSidebarOpen = ref(false);
const visibleNavigation = navigation.filter((item) => !item.requiresSuperAdmin || page.props.auth.user?.type === 'super_admin');
const currentPath = computed(() => page.url.split('?')[0]);

const isActive = (href) => currentPath.value === href || currentPath.value.startsWith(`${href}/`);

const closeSidebar = () => {
    isSidebarOpen.value = false;
};
</script>

<template>
    <div class="min-h-screen bg-zinc-50 text-zinc-950">
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 border-r border-zinc-200 bg-white lg:flex lg:flex-col">
            <div class="flex h-full flex-col">
                <div class="border-b border-zinc-200 px-5 py-5">
                    <Link href="/admin/dashboard" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-teal-700 text-sm font-bold text-white">FS</span>
                        <span>
                            <span class="block text-base font-semibold">FLOW Siegen</span>
                            <span class="block text-sm text-zinc-500">Admin workspace</span>
                        </span>
                    </Link>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    <Link
                        v-for="item in visibleNavigation"
                        :key="item.href"
                        :href="item.href"
                        class="block rounded-md px-3 py-2 text-sm font-medium transition"
                        :class="isActive(item.href)
                            ? 'bg-teal-700 text-white'
                            : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="space-y-3 border-t border-zinc-200 p-4 text-sm">
                    <Link href="/participant/dashboard" class="block rounded-md border border-zinc-300 px-3 py-2 text-center font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800">
                        Participant view
                    </Link>
                    <Link href="/logout" method="post" as="button" class="w-full rounded-md bg-zinc-900 px-3 py-2 font-medium text-white hover:bg-zinc-700">
                        Sign out
                    </Link>
                </div>
            </div>
        </aside>

        <div v-if="isSidebarOpen" class="fixed inset-0 z-40 bg-zinc-950/40 lg:hidden" @click="closeSidebar"></div>

        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 border-r border-zinc-200 bg-white transition-transform duration-200 lg:hidden"
            :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-4">
                    <Link href="/admin/dashboard" class="flex items-center gap-3" @click="closeSidebar">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-teal-700 text-sm font-bold text-white">FS</span>
                        <span>
                            <span class="block text-base font-semibold">FLOW Siegen</span>
                            <span class="block text-sm text-zinc-500">Admin workspace</span>
                        </span>
                    </Link>
                    <button type="button" class="rounded-md p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" @click="closeSidebar">
                        <span class="sr-only">Close navigation</span>
                        <span class="block h-5 w-5 text-center text-xl leading-5">&times;</span>
                    </button>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    <Link
                        v-for="item in visibleNavigation"
                        :key="item.href"
                        :href="item.href"
                        class="block rounded-md px-3 py-2 text-sm font-medium transition"
                        :class="isActive(item.href)
                            ? 'bg-teal-700 text-white'
                            : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950'"
                        @click="closeSidebar"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="space-y-3 border-t border-zinc-200 p-4 text-sm">
                    <Link href="/participant/dashboard" class="block rounded-md border border-zinc-300 px-3 py-2 text-center font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800" @click="closeSidebar">
                        Participant view
                    </Link>
                    <Link href="/logout" method="post" as="button" class="w-full rounded-md bg-zinc-900 px-3 py-2 font-medium text-white hover:bg-zinc-700">
                        Sign out
                    </Link>
                </div>
            </div>
        </aside>

        <div class="lg:pl-72">
            <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white/95 backdrop-blur">
                <div class="flex min-h-16 items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                    <button type="button" class="rounded-md border border-zinc-300 p-2 text-zinc-600 hover:border-teal-700 hover:text-teal-800 lg:hidden" @click="isSidebarOpen = true">
                        <span class="sr-only">Open navigation</span>
                        <span class="block h-0.5 w-5 bg-current"></span>
                        <span class="mt-1.5 block h-0.5 w-5 bg-current"></span>
                        <span class="mt-1.5 block h-0.5 w-5 bg-current"></span>
                    </button>

                    <div>
                        <p class="text-sm font-medium text-teal-700">FLOW Siegen</p>
                        <p class="text-base font-semibold text-zinc-950">Workshop administration</p>
                    </div>

                    <div class="hidden items-center gap-2 text-sm sm:flex">
                        <span class="rounded-full bg-zinc-100 px-3 py-1 font-medium text-zinc-600">
                            {{ page.props.auth.user?.type === 'super_admin' ? 'Super admin' : 'Facilitator' }}
                        </span>
                    </div>
                </div>
            </header>

            <main class="min-h-[calc(100vh-8rem)] px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <slot />
                </div>
            </main>

            <footer class="border-t border-zinc-200 bg-white">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-sm text-zinc-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p>FLOW Siegen research prototype</p>
                    <p>Workshop data, feedback, learning assessment, and equipment tracking</p>
                </div>
            </footer>
        </div>
    </div>
</template>
