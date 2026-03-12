<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
});

const navigationItems = [
    {
        label: 'Overview',
        routeName: 'admin.dashboard',
        href: route('admin.dashboard'),
        active: 'admin.dashboard',
    },
    {
        label: 'Users',
        routeName: 'admin.users.index',
        href: route('admin.users.index'),
        active: 'admin.users.*',
    },
    {
        label: 'Roles & Permissions',
        routeName: 'admin.roles.index',
        href: route('admin.roles.index'),
        active: 'admin.roles.*',
    },
];
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    {{ title }}
                </h2>
                <p v-if="description" class="text-sm text-gray-500 dark:text-gray-400">
                    {{ description }}
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[17rem_minmax(0,1fr)] lg:px-8">
                <aside class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h3 class="text-sm font-semibold uppercase tracking-[0.2em] text-indigo-600 dark:text-indigo-400">
                            Admin backend
                        </h3>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Manage the core operational area of the application.
                        </p>
                    </div>

                    <nav class="space-y-1 p-3">
                        <Link
                            v-for="item in navigationItems"
                            :key="item.routeName"
                            :href="item.href"
                            class="flex items-center rounded-xl px-3 py-2 text-sm font-medium transition"
                            :class="
                                route().current(item.active)
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'
                                    : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700/50'
                            "
                        >
                            {{ item.label }}
                        </Link>
                    </nav>
                </aside>

                <section class="space-y-6">
                    <slot />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
