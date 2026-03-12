<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentUsers: {
        type: Array,
        required: true,
    },
});

const statCards = [
    { key: 'users', label: 'Total users' },
    { key: 'admins', label: 'Admin users' },
    { key: 'roles', label: 'Roles' },
    { key: 'permissions', label: 'Permissions' },
];
</script>

<template>
    <Head title="Admin Overview" />

    <AdminLayout
        title="Admin Overview"
        description="A starter control panel for managing users, roles, and application access."
    >
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="card in statCards"
                :key="card.key"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800"
            >
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                    {{ card.label }}
                </p>
                <p class="mt-3 text-3xl font-semibold text-gray-900 dark:text-gray-100">
                    {{ stats[card.key] }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,0.7fr)]">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Recent users</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Latest accounts created in the application.
                        </p>
                    </div>
                    <Link :href="route('admin.users.index')" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        View all
                    </Link>
                </div>

                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <div
                        v-for="user in recentUsers"
                        :key="user.id"
                        class="flex items-center justify-between gap-4 px-5 py-4"
                    >
                        <div>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ user.name }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ user.email }}</p>
                        </div>
                        <p class="text-xs uppercase tracking-wide text-gray-400 dark:text-gray-500">
                            {{ user.created_at }}
                        </p>
                    </div>
                    <div
                        v-if="recentUsers.length === 0"
                        class="px-5 py-10 text-sm text-gray-500 dark:text-gray-400"
                    >
                        No users found yet.
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-dashed border-indigo-300 bg-indigo-50/60 p-6 dark:border-indigo-500/30 dark:bg-indigo-500/10">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Next admin steps</h3>
                <ul class="mt-4 space-y-3 text-sm text-gray-600 dark:text-gray-300">
                    <li>Connect user editing and role assignment actions.</li>
                    <li>Split permissions into finer-grained capabilities.</li>
                    <li>Add admin audit logging and activity history.</li>
                </ul>
            </div>
        </div>
    </AdminLayout>
</template>
