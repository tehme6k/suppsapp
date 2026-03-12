<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const form = reactive({
    search: props.filters.search ?? '',
});

function submitSearch() {
    router.get(
        route('admin.users.index'),
        { search: form.search },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <Head title="Admin Users" />

    <AdminLayout
        title="User Management"
        description="Review application users and the roles currently assigned to them."
    >
        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-col gap-4 border-b border-gray-200 px-5 py-4 md:flex-row md:items-end md:justify-between dark:border-gray-700">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Users</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Search users and inspect their current access level.
                    </p>
                </div>

                <form class="flex w-full max-w-md gap-3" @submit.prevent="submitSearch">
                    <input
                        v-model="form.search"
                        type="search"
                        placeholder="Search by name or email"
                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                    />
                    <button
                        type="submit"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-500"
                    >
                        Search
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">User</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Roles</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                        <tr v-for="user in users.data" :key="user.id">
                            <td class="px-5 py-4">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ user.name }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">{{ user.email }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="role in user.roles"
                                        :key="role"
                                        class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"
                                    >
                                        {{ role }}
                                    </span>
                                    <span
                                        v-if="user.roles.length === 0"
                                        class="text-sm text-gray-400 dark:text-gray-500"
                                    >
                                        No roles assigned
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">
                                {{ user.created_at }}
                            </td>
                        </tr>
                        <tr v-if="users.data.length === 0">
                            <td colspan="3" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No users matched the current filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-gray-200 px-5 py-4 dark:border-gray-700">
                <Link
                    v-for="link in users.links"
                    :key="`${link.label}-${link.url}`"
                    :href="link.url || '#'"
                    class="rounded-lg px-3 py-2 text-sm transition"
                    :class="
                        link.active
                            ? 'bg-indigo-600 text-white'
                            : link.url
                              ? 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-gray-600'
                              : 'cursor-not-allowed bg-gray-50 text-gray-300 dark:bg-gray-800 dark:text-gray-600'
                    "
                    preserve-scroll
                    preserve-state
                    v-html="link.label"
                />
            </div>
        </div>
    </AdminLayout>
</template>
