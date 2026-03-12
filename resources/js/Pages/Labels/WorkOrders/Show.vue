<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    workOrder: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    labelSummary: {
        type: Array,
        required: true,
    },
    transactions: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const canViewCosts = computed(() => Boolean(page.props.auth?.can?.viewLabelCosts));

function formatCurrency(value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value));
}

function formatUnitCost(value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 4,
        maximumFractionDigits: 4,
    }).format(Number(value));
}
</script>

<template>
    <Head :title="`Work Order ${workOrder.number}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        {{ workOrder.number }} — {{ workOrder.name }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Production run history for this work order.
                    </p>
                </div>

                <Link
                    :href="route('labels.index')"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-700 dark:bg-gray-200 dark:text-gray-900 dark:hover:bg-white"
                >
                    Back to labels
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ workOrder.status }}</p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Transactions</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ summary.transactions }}</p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Labels checked out</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ summary.labelsCheckedOut }}</p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Labels returned</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ summary.labelsReturned }}</p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Currently on job</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ summary.currentlyOnJob }}</p>
                    </div>
                    <div
                        v-if="canViewCosts"
                        class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10"
                    >
                        <p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">Assigned cost</p>
                        <p class="mt-3 text-2xl font-semibold text-emerald-900 dark:text-emerald-100">
                            {{ formatCurrency(summary.totalAssignedCost) }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Run details</h3>
                        <dl class="mt-4 space-y-3 text-sm text-gray-600 dark:text-gray-300">
                            <div>
                                <dt class="font-medium text-gray-900 dark:text-gray-100">Created</dt>
                                <dd>{{ workOrder.created_at }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-gray-900 dark:text-gray-100">Last updated</dt>
                                <dd>{{ workOrder.updated_at }}</dd>
                            </div>
                            <div v-if="workOrder.notes">
                                <dt class="font-medium text-gray-900 dark:text-gray-100">Notes</dt>
                                <dd>{{ workOrder.notes }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Label usage by SKU</h3>
                        <div class="mt-4 space-y-3">
                            <div
                                v-for="entry in labelSummary"
                                :key="entry.label_item.sku"
                                class="rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-700"
                                 >
                                 <div class="font-medium text-gray-900 dark:text-gray-100">
                                     {{ entry.label_item.sku }} — {{ entry.label_item.name }}
                                 </div>
                                 <div class="mt-2 grid gap-2 text-sm text-gray-600 dark:text-gray-300" :class="canViewCosts ? 'grid-cols-5' : 'grid-cols-4'">
                                     <span>Out: {{ entry.checked_out }}</span>
                                     <span>Returned: {{ entry.returned }}</span>
                                     <span>Net moved: {{ entry.net_used }}</span>
                                     <span>On job: {{ entry.currently_on_job }}</span>
                                     <span v-if="canViewCosts">Cost: {{ formatCurrency(entry.current_total_cost) }}</span>
                                 </div>
                                 <div v-if="canViewCosts && entry.cost_per_label !== null" class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                     Cost per label: {{ formatUnitCost(entry.cost_per_label) }}
                                 </div>
                             </div>

                            <div v-if="labelSummary.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                No label movements are linked to this work order yet.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Transaction history</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Date</th>
                                     <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">SKU</th>
                                     <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Type</th>
                                     <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Delta</th>
                                     <th
                                         v-if="canViewCosts"
                                         class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400"
                                     >
                                         Cost
                                     </th>
                                     <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Details</th>
                                 </tr>
                             </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                <tr v-for="transaction in transactions" :key="transaction.id">
                                    <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">{{ transaction.created_at }}</td>
                                    <td class="px-5 py-4">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ transaction.label_item.sku }}</div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ transaction.label_item.name }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                        {{ transaction.type }}
                                        <span v-if="transaction.reason" class="text-gray-400 dark:text-gray-500">· {{ transaction.reason }}</span>
                                    </td>
                                     <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                         {{ transaction.inventory_delta > 0 ? '+' : '' }}{{ transaction.inventory_delta }}
                                     </td>
                                     <td v-if="canViewCosts" class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                         <div>{{ formatCurrency(transaction.total_cost) }}</div>
                                         <div class="text-xs text-gray-500 dark:text-gray-400">{{ formatUnitCost(transaction.cost_per_label) }}/label</div>
                                     </td>
                                     <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">
                                         <div v-if="transaction.roll_count">{{ transaction.roll_count }} roll(s)</div>
                                         <div v-if="transaction.reference">Ref: {{ transaction.reference }}</div>
                                        <div v-if="transaction.recorded_by">By: {{ transaction.recorded_by }}</div>
                                        <div v-if="transaction.notes">{{ transaction.notes }}</div>
                                    </td>
                                 </tr>
                                 <tr v-if="transactions.length === 0">
                                     <td :colspan="canViewCosts ? 6 : 5" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                         No history has been recorded for this work order.
                                     </td>
                                 </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
