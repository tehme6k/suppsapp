<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    roles: {
        type: Array,
        required: true,
    },
    permissions: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <Head title="Roles & Permissions" />

    <AdminLayout
        title="Roles & Permissions"
        description="See how access is grouped today so future admin actions can build on a clear foundation."
    >
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Roles</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Current roles and the permissions each role grants.
                    </p>
                </div>

                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <div v-for="role in roles" :key="role.id" class="px-5 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h4 class="font-semibold text-gray-900 dark:text-gray-100">{{ role.name }}</h4>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Assigned to {{ role.users_count }} {{ role.users_count === 1 ? 'user' : 'users' }}
                                </p>
                            </div>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                {{ role.permissions.length }} permissions
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="permission in role.permissions"
                                :key="permission"
                                class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"
                            >
                                {{ permission }}
                            </span>
                            <span
                                v-if="role.permissions.length === 0"
                                class="text-sm text-gray-400 dark:text-gray-500"
                            >
                                No permissions assigned
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Available permissions</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Permissions available for future role assignment flows.
                    </p>
                </div>

                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    <li
                        v-for="permission in permissions"
                        :key="permission.id"
                        class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200"
                    >
                        {{ permission.name }}
                    </li>
                    <li
                        v-if="permissions.length === 0"
                        class="px-5 py-10 text-sm text-gray-500 dark:text-gray-400"
                    >
                        No permissions defined yet.
                    </li>
                </ul>
            </div>
        </div>
    </AdminLayout>
</template>
