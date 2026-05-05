<script setup>
import { Link } from '@inertiajs/vue3';

const navigation = [
    { label: 'Dashboard', href: '/participant/dashboard' },
    { label: 'Feedback', href: '/participant/feedback' },
    { label: 'Quizzes', href: '/participant/quizzes' },
    { label: 'Equipment issues', href: '/participant/equipment-issues' },
    { label: 'Badges', href: '/participant/badges' },
];

const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

const isActive = (href) => currentPath === href || currentPath.startsWith(`${href}/`);
</script>

<template>
    <div class="min-h-screen bg-white text-zinc-950">
        <header class="border-b border-zinc-200 bg-teal-800 text-white">
            <nav class="mx-auto flex max-w-5xl flex-col gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <a href="/participant/dashboard" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-sm font-bold text-teal-800">
                            FS
                        </span>
                        <span>
                            <span class="block text-base font-semibold">FLOW Siegen</span>
                            <span class="block text-sm text-teal-100">Participant area</span>
                        </span>
                    </a>

                    <Link :href="route('participant.logout')" method="post" as="button" class="w-fit rounded-md bg-white px-3 py-2 text-sm font-medium text-teal-800 hover:bg-teal-50">
                        Sign out
                    </Link>
                </div>

                <div class="flex gap-2 overflow-x-auto pb-1">
                    <a
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium transition"
                        :class="isActive(item.href)
                            ? 'bg-white text-teal-800'
                            : 'text-teal-50 hover:bg-teal-700'"
                    >
                        {{ item.label }}
                    </a>
                </div>
            </nav>
        </header>

        <main class="mx-auto min-h-[calc(100vh-12rem)] max-w-5xl px-4 py-6 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-zinc-200 bg-zinc-50">
            <div class="mx-auto max-w-5xl px-4 py-5 text-sm text-zinc-500 sm:px-6 lg:px-8">
                FLOW Siegen participant workspace
            </div>
        </footer>
    </div>
</template>
