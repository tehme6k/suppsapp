<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200"
            >
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800"
                >
                    <div class="space-y-4 p-6 text-gray-900 dark:text-gray-100">
                        <p>You're logged in!</p>

                        <div
                            class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900/40"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <h3 class="font-semibold text-slate-900 dark:text-slate-100">
                                        Label inventory
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        Receive labels, check them out to production, and log estimated returns.
                                    </p>
                                </div>
                                <Link
                                    :href="route('labels.index')"
                                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-slate-200 dark:text-slate-900 dark:hover:bg-white"
                                >
                                    Open labels
                                </Link>
                            </div>
                        </div>

                        <div
                            v-if="$page.props.auth.can.accessAdmin"
                            class="rounded-xl border border-indigo-200 bg-indigo-50 p-4 dark:border-indigo-500/20 dark:bg-indigo-500/10"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <h3 class="font-semibold text-indigo-900 dark:text-indigo-200">
                                        Admin access enabled
                                    </h3>
                                    <p class="mt-1 text-sm text-indigo-800 dark:text-indigo-300">
                                        Open the admin backend to manage users, roles, and permissions.
                                    </p>
                                </div>
                                <Link
                                    :href="route('admin.dashboard')"
                                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-500"
                                >
                                    Open admin
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
