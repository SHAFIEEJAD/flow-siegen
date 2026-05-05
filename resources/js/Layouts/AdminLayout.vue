<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const navigation = [
    { label: 'Dashboard', href: '/admin/dashboard' },
    { label: 'Workshops', href: '/admin/workshops' },
    { label: 'Organizations', href: '/admin/organizations' },
    { label: 'Participants', href: '/admin/participants' },
    { label: 'Attendance', href: '/admin/attendance' },
    { label: 'Curricula', href: '/admin/curricula' },
    { label: 'Feedback', href: '/admin/feedback' },
    { label: 'Quizzes', href: '/admin/quizzes' },
    { label: 'Equipment', href: '/admin/equipment' },
    { label: 'Reports', href: '/admin/reports' },
    { label: 'Facilitators', href: '/admin/facilitators', requiresSuperAdmin: true },
];

const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';
const page = usePage();
const visibleNavigation = navigation.filter((item) => !item.requiresSuperAdmin || page.props.auth.user?.type === 'super_admin');

const isActive = (href) => currentPath === href || currentPath.startsWith(`${href}/`);
</script>

<template>
    <div class="min-h-screen bg-zinc-50 text-zinc-950">
        <header class="border-b border-zinc-200 bg-white">
            <nav class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <a href="/admin/dashboard" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-teal-700 text-sm font-bold text-white">
                            FS
                        </span>
                        <span>
                            <span class="block text-base font-semibold">FLOW Siegen</span>
                            <span class="block text-sm text-zinc-500">Admin workspace</span>
                        </span>
                    </a>

                    <div class="flex items-center gap-3 text-sm">
                        <a href="/participant/dashboard" class="rounded-md border border-zinc-300 px-3 py-2 font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800">
                            Participant view
                        </a>
                        <Link href="/logout" method="post" as="button" class="rounded-md bg-zinc-900 px-3 py-2 font-medium text-white hover:bg-zinc-700">
                            Sign out
                        </Link>
                    </div>
                </div>

                <div class="flex gap-2 overflow-x-auto pb-1">
                    <a
                        v-for="item in visibleNavigation"
                        :key="item.href"
                        :href="item.href"
                        class="whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium transition"
                        :class="isActive(item.href)
                            ? 'bg-teal-700 text-white'
                            : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950'"
                    >
                        {{ item.label }}
                    </a>
                </div>
            </nav>
        </header>

        <main class="mx-auto min-h-[calc(100vh-13rem)] max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-zinc-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-sm text-zinc-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p>FLOW Siegen research prototype</p>
                <p>Workshop data, feedback, learning assessment, and equipment tracking</p>
            </div>
        </footer>
    </div>
</template>
