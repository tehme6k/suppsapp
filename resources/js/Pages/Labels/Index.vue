<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    summary: {
        type: Object,
        required: true,
    },
    labelItems: {
        type: Array,
        required: true,
    },
    workOrders: {
        type: Array,
        required: true,
    },
    selectableWorkOrders: {
        type: Array,
        required: true,
    },
    recentTransactions: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const canViewCosts = computed(() => Boolean(page.props.auth?.can?.viewLabelCosts));
const canEditCosts = computed(() => Boolean(page.props.auth?.can?.editLabelCosts));
const currentMonth = new Date().toISOString().slice(0, 7);

const defaultItemId = props.labelItems[0]?.id ?? '';
const defaultWorkOrderId = props.selectableWorkOrders[0]?.id ?? '';
const selectableWorkOrders = computed(() => props.selectableWorkOrders);
const lowStockItems = computed(() => props.labelItems.filter((item) => item.is_low_stock));
const labelItemsById = computed(() =>
    Object.fromEntries(props.labelItems.map((item) => [String(item.id), item])),
);

const itemForm = useForm({
    sku: '',
    name: '',
    description: '',
    low_stock_threshold: '',
    cost_per_label: '',
});

const workOrderForm = useForm({
    number: '',
    name: '',
    status: 'open',
    notes: '',
});

const receiveForm = useForm({
    label_item_id: defaultItemId,
    quantity: '',
    roll_count: '',
    work_order_id: '',
    reference: '',
    notes: '',
});

const checkoutForm = useForm({
    label_item_id: defaultItemId,
    quantity: '',
    roll_count: '',
    work_order_id: defaultWorkOrderId,
    reference: '',
    notes: '',
});

const returnForm = useForm({
    label_item_id: defaultItemId,
    quantity: '',
    roll_count: '',
    work_order_id: defaultWorkOrderId,
    reference: '',
    notes: '',
});

const adjustmentForm = useForm({
    label_item_id: defaultItemId,
    quantity: '',
    direction: 'decrease',
    reason: 'correction',
    roll_count: '',
    work_order_id: '',
    reference: '',
    notes: '',
});

const thresholdForm = useForm({
    label_item_id: defaultItemId,
    low_stock_threshold: props.labelItems[0]?.low_stock_threshold ?? '',
});

const costForm = useForm({
    label_item_id: defaultItemId,
    cost_per_label: props.labelItems[0]?.cost_per_label ?? '',
});

const cycleCountForm = useForm({
    label_item_id: defaultItemId,
    counted_quantity: '',
    roll_count: '',
    work_order_id: '',
    reference: '',
    notes: '',
});

const selectedThresholdItem = computed(() => labelItemsById.value[String(thresholdForm.label_item_id)] ?? null);
const selectedCostItem = computed(() => labelItemsById.value[String(costForm.label_item_id)] ?? null);
const selectedCycleCountItem = computed(() => labelItemsById.value[String(cycleCountForm.label_item_id)] ?? null);
const cycleCountDelta = computed(() => {
    if (!selectedCycleCountItem.value || cycleCountForm.counted_quantity === '') {
        return null;
    }

    const countedQuantity = Number(cycleCountForm.counted_quantity);

    if (!Number.isInteger(countedQuantity) || countedQuantity < 0) {
        return null;
    }

    return countedQuantity - selectedCycleCountItem.value.current_quantity;
});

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

function resetMovementForm(form, defaults = {}) {
    form.reset();

    Object.entries(defaults).forEach(([key, value]) => {
        form[key] = value;
    });
}

function submitItem() {
    itemForm.transform((data) => {
        const payload = { ...data };

        if (!canEditCosts.value || payload.cost_per_label === '') {
            delete payload.cost_per_label;
        }

        return payload;
    });

    itemForm.post(route('labels.items.store'), {
        preserveScroll: true,
        onSuccess: () => {
            itemForm.reset();
            itemForm.transform((data) => data);
        },
    });
}

function syncThresholdFromSelectedItem() {
    thresholdForm.low_stock_threshold = selectedThresholdItem.value?.low_stock_threshold ?? '';
}

function syncCostFromSelectedItem() {
    costForm.cost_per_label = selectedCostItem.value?.cost_per_label ?? '';
}

function submitThreshold() {
    thresholdForm.patch(route('labels.items.threshold.update', thresholdForm.label_item_id), {
        preserveScroll: true,
    });
}

function submitCost() {
    costForm.patch(route('labels.items.cost.update', costForm.label_item_id), {
        preserveScroll: true,
    });
}

function submitWorkOrder() {
    workOrderForm.post(route('labels.work-orders.store'), {
        preserveScroll: true,
        onSuccess: () => {
            workOrderForm.reset();
            workOrderForm.status = 'open';
        },
    });
}

function submitReceive() {
    receiveForm.post(route('labels.receive.store'), {
        preserveScroll: true,
        onSuccess: () => resetMovementForm(receiveForm, { label_item_id: props.labelItems[0]?.id ?? '' }),
    });
}

function submitCheckout() {
    checkoutForm.post(route('labels.checkout.store'), {
        preserveScroll: true,
        onSuccess: () =>
            resetMovementForm(checkoutForm, {
                label_item_id: props.labelItems[0]?.id ?? '',
                work_order_id: props.selectableWorkOrders[0]?.id ?? '',
            }),
    });
}

function submitReturn() {
    returnForm.post(route('labels.return.store'), {
        preserveScroll: true,
        onSuccess: () =>
            resetMovementForm(returnForm, {
                label_item_id: props.labelItems[0]?.id ?? '',
                work_order_id: props.selectableWorkOrders[0]?.id ?? '',
            }),
    });
}

function submitAdjustment() {
    adjustmentForm.post(route('labels.adjust.store'), {
        preserveScroll: true,
        onSuccess: () =>
            resetMovementForm(adjustmentForm, {
                label_item_id: props.labelItems[0]?.id ?? '',
                direction: 'decrease',
                reason: 'correction',
                work_order_id: '',
            }),
    });
}

function submitCycleCount() {
    cycleCountForm.post(route('labels.cycle-count.store'), {
        preserveScroll: true,
        onSuccess: () =>
            resetMovementForm(cycleCountForm, {
                label_item_id: props.labelItems[0]?.id ?? '',
                work_order_id: '',
            }),
    });
}

function toggleWorkOrderStatus(workOrder) {
    router.patch(
        workOrder.status === 'open'
            ? route('labels.work-orders.close', workOrder.id)
            : route('labels.work-orders.reopen', workOrder.id),
        {},
        { preserveScroll: true },
    );
}

function transactionTone(transaction) {
    if (transaction.type === 'adjustment') {
        return transaction.inventory_delta >= 0
            ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300'
            : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300';
    }

    return transaction.inventory_delta > 0
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
}
</script>

<template>
    <Head title="Label Inventory" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Label Inventory
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Manage label stock by SKU with production work orders, checkouts, returns, and cycle-count adjustments.
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div
                    v-if="page.props.flash.success"
                    class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200"
                >
                    {{ page.props.flash.success }}
                </div>

                <div class="grid gap-4 md:grid-cols-3" :class="canViewCosts ? 'xl:grid-cols-7' : 'xl:grid-cols-6'">
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Labels on hand</p>
                        <p class="mt-3 text-3xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ summary.totalLabelsOnHand }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Tracked SKUs</p>
                        <p class="mt-3 text-3xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ summary.trackedSkus }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10">
                        <p class="text-sm font-medium text-amber-700 dark:text-amber-300">Low-stock SKUs</p>
                        <p class="mt-3 text-3xl font-semibold text-amber-900 dark:text-amber-100">
                            {{ summary.lowStockSkus }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Open work orders</p>
                        <p class="mt-3 text-3xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ summary.openWorkOrders }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Closed work orders</p>
                        <p class="mt-3 text-3xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ summary.closedWorkOrders }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Estimated returns logged</p>
                        <p class="mt-3 text-3xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ summary.recentEstimatedReturns }}
                        </p>
                    </div>
                    <div
                        v-if="canViewCosts"
                        class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10"
                    >
                        <p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">Inventory value on hand</p>
                        <p class="mt-3 text-3xl font-semibold text-emerald-900 dark:text-emerald-100">
                            {{ formatCurrency(summary.totalCostOnHand) }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="lowStockItems.length > 0"
                    class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-100"
                >
                    <div class="flex flex-col gap-2">
                        <p class="font-medium">Low-stock attention needed</p>
                        <p>
                            {{ lowStockItems.map((item) => `${item.sku} (${item.current_quantity} on hand / threshold ${item.low_stock_threshold})`).join(', ') }}
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 shadow-sm dark:border-slate-700 dark:bg-slate-900/30">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Printable reconciliation report</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                Open a print-friendly stock reconciliation report for recent inventory movement and cycle count changes.
                            </p>
                        </div>

                        <a
                            :href="route('labels.report')"
                            target="_blank"
                            rel="noreferrer"
                            class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-slate-200 dark:text-slate-900 dark:hover:bg-white"
                        >
                            Open report
                        </a>
                    </div>
                </div>

                <div
                    v-if="canViewCosts"
                    class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 shadow-sm dark:border-slate-700 dark:bg-slate-900/30"
                >
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Monthly label cost report</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                Review inventory value and label cost currently tied to open work orders for a selected month.
                            </p>
                        </div>

                        <a
                            :href="route('labels.monthly-report', { month: currentMonth })"
                            target="_blank"
                            rel="noreferrer"
                            class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-slate-200 dark:text-slate-900 dark:hover:bg-white"
                        >
                            Open monthly report
                        </a>
                    </div>
                </div>

                <div class="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,0.65fr)]">
                    <div class="space-y-6">
                        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Current inventory</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Total label count stays authoritative; roll counts and work orders provide operational context.
                                </p>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                                        <tr>
                                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">SKU</th>
                                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Name</th>
                                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">On hand</th>
                                            <th
                                                v-if="canViewCosts"
                                                class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400"
                                            >
                                                Cost / label
                                            </th>
                                            <th
                                                v-if="canViewCosts"
                                                class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400"
                                            >
                                                Total cost
                                            </th>
                                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Low-stock threshold</th>
                                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Status</th>
                                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Updated</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                        <tr
                                            v-for="item in labelItems"
                                            :key="item.id"
                                            :class="item.is_low_stock ? 'bg-amber-50/60 dark:bg-amber-500/5' : ''"
                                        >
                                            <td class="px-5 py-4 font-medium text-gray-900 dark:text-gray-100">{{ item.sku }}</td>
                                             <td class="px-5 py-4">
                                                 <div class="font-medium text-gray-900 dark:text-gray-100">{{ item.name }}</div>
                                                 <div class="text-sm text-gray-500 dark:text-gray-400">{{ item.description || '—' }}</div>
                                             </td>
                                             <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">{{ item.current_quantity }}</td>
                                             <td v-if="canViewCosts" class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                                 {{ formatUnitCost(item.cost_per_label) }}
                                             </td>
                                             <td v-if="canViewCosts" class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                                 {{ formatCurrency(item.total_cost_on_hand) }}
                                             </td>
                                             <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                                 {{ item.low_stock_threshold ?? '—' }}
                                             </td>
                                            <td class="px-5 py-4">
                                                <span
                                                    class="rounded-full px-2.5 py-1 text-xs font-medium"
                                                    :class="
                                                        item.is_low_stock
                                                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-200'
                                                            : item.low_stock_threshold !== null
                                                              ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                              : 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200'
                                                    "
                                                >
                                                    {{ item.is_low_stock ? 'Low stock' : item.low_stock_threshold !== null ? 'Healthy' : 'No threshold' }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">{{ item.updated_at }}</td>
                                         </tr>
                                         <tr v-if="labelItems.length === 0">
                                             <td :colspan="canViewCosts ? 8 : 6" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                                 Create your first label SKU to begin tracking inventory.
                                             </td>
                                         </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid gap-6 lg:grid-cols-2">
                            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Production work orders</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Tie label checkouts and returns to batches or work orders for better traceability.
                                </p>

                                <form class="mt-4 space-y-4" @submit.prevent="submitWorkOrder">
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <InputLabel value="Work order / batch #" />
                                            <TextInput v-model="workOrderForm.number" class="mt-1 block w-full" />
                                            <InputError class="mt-2" :message="workOrderForm.errors.number" />
                                        </div>
                                        <div>
                                            <InputLabel value="Status" />
                                            <select
                                                v-model="workOrderForm.status"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                            >
                                                <option value="open">Open</option>
                                                <option value="closed">Closed</option>
                                            </select>
                                            <InputError class="mt-2" :message="workOrderForm.errors.status" />
                                        </div>
                                    </div>

                                    <div>
                                        <InputLabel value="Name" />
                                        <TextInput v-model="workOrderForm.name" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="workOrderForm.errors.name" />
                                    </div>

                                    <div>
                                        <InputLabel value="Notes (optional)" />
                                        <textarea
                                            v-model="workOrderForm.notes"
                                            rows="2"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        />
                                        <InputError class="mt-2" :message="workOrderForm.errors.notes" />
                                    </div>

                                    <PrimaryButton :disabled="workOrderForm.processing">Create work order</PrimaryButton>
                                </form>

                                <div class="mt-6 space-y-3">
                                    <div
                                        v-for="workOrder in workOrders"
                                        :key="workOrder.id"
                                        class="rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-700"
                                    >
                                        <div class="flex items-start justify-between gap-4">
                                            <div>
                                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ workOrder.number }}</p>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ workOrder.name }}</p>
                                                <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">{{ workOrder.created_at }}</p>
                                            </div>
                                            <div class="flex flex-col items-end gap-2">
                                                <span
                                                    class="rounded-full px-2.5 py-1 text-xs font-medium"
                                                    :class="
                                                        workOrder.status === 'open'
                                                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                            : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'
                                                    "
                                                >
                                                    {{ workOrder.status }}
                                                </span>

                                                <button
                                                    type="button"
                                                    class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                                                    @click="toggleWorkOrderStatus(workOrder)"
                                                >
                                                    {{ workOrder.status === 'open' ? 'Close' : 'Reopen' }}
                                                </button>
                                            </div>
                                        </div>
                                        <p v-if="workOrder.notes" class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                            {{ workOrder.notes }}
                                        </p>
                                        <div class="mt-3">
                                            <Link
                                                :href="route('labels.work-orders.show', workOrder.id)"
                                                class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                                            >
                                                View production history
                                            </Link>
                                        </div>
                                    </div>

                                    <div v-if="workOrders.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                        No work orders have been created yet.
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Cycle count & manual adjustment</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Reconcile physical counts with the system, then use manual adjustments for waste, damage, or one-off corrections.
                                </p>

                                <form class="mt-4 space-y-4" @submit.prevent="submitCycleCount">
                                    <div>
                                        <InputLabel value="Cycle count SKU" />
                                        <select
                                            v-model="cycleCountForm.label_item_id"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                            :disabled="labelItems.length === 0"
                                        >
                                            <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                        </select>
                                        <InputError class="mt-2" :message="cycleCountForm.errors.label_item_id" />
                                    </div>

                                    <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700 dark:bg-slate-900/60 dark:text-slate-200">
                                        <p>
                                            Current on hand:
                                            <span class="font-semibold">{{ selectedCycleCountItem?.current_quantity ?? 0 }}</span>
                                        </p>
                                        <p v-if="cycleCountDelta !== null" class="mt-1">
                                            Variance preview:
                                            <span :class="cycleCountDelta >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300'">
                                                {{ cycleCountDelta > 0 ? '+' : '' }}{{ cycleCountDelta }}
                                            </span>
                                        </p>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <InputLabel value="Counted on hand" />
                                            <TextInput v-model="cycleCountForm.counted_quantity" type="number" min="0" class="mt-1 block w-full" />
                                            <InputError class="mt-2" :message="cycleCountForm.errors.counted_quantity" />
                                        </div>
                                        <div>
                                            <InputLabel value="Counted rolls (optional)" />
                                            <TextInput v-model="cycleCountForm.roll_count" type="number" min="1" class="mt-1 block w-full" />
                                            <InputError class="mt-2" :message="cycleCountForm.errors.roll_count" />
                                        </div>
                                    </div>

                                    <div>
                                        <InputLabel value="Related work order (optional)" />
                                        <select
                                            v-model="cycleCountForm.work_order_id"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        >
                                            <option value="">None</option>
                                            <option v-for="workOrder in selectableWorkOrders" :key="workOrder.id" :value="workOrder.id">
                                                {{ workOrder.number }} — {{ workOrder.name }}
                                            </option>
                                        </select>
                                        <InputError class="mt-2" :message="cycleCountForm.errors.work_order_id" />
                                    </div>

                                    <div>
                                        <InputLabel value="Reference (optional)" />
                                        <TextInput v-model="cycleCountForm.reference" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="cycleCountForm.errors.reference" />
                                    </div>

                                    <div>
                                        <InputLabel value="Notes (optional)" />
                                        <textarea
                                            v-model="cycleCountForm.notes"
                                            rows="2"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        />
                                        <InputError class="mt-2" :message="cycleCountForm.errors.notes" />
                                    </div>

                                    <PrimaryButton :disabled="cycleCountForm.processing || labelItems.length === 0">Record cycle count</PrimaryButton>
                                </form>

                                <div class="my-6 border-t border-gray-200 dark:border-gray-700" />

                                <form class="space-y-4" @submit.prevent="submitAdjustment">
                                    <div>
                                        <InputLabel value="Label SKU" />
                                        <select
                                            v-model="adjustmentForm.label_item_id"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                            :disabled="labelItems.length === 0"
                                        >
                                            <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                        </select>
                                        <InputError class="mt-2" :message="adjustmentForm.errors.label_item_id" />
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <InputLabel value="Direction" />
                                            <select
                                                v-model="adjustmentForm.direction"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                            >
                                                <option value="decrease">Decrease inventory</option>
                                                <option value="increase">Increase inventory</option>
                                            </select>
                                            <InputError class="mt-2" :message="adjustmentForm.errors.direction" />
                                        </div>
                                        <div>
                                            <InputLabel value="Reason" />
                                            <select
                                                v-model="adjustmentForm.reason"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                            >
                                                <option value="waste">Waste</option>
                                                <option value="damage">Damage</option>
                                                <option value="correction">Correction</option>
                                                <option value="other">Other</option>
                                            </select>
                                            <InputError class="mt-2" :message="adjustmentForm.errors.reason" />
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <InputLabel value="Label quantity" />
                                            <TextInput v-model="adjustmentForm.quantity" type="number" min="1" class="mt-1 block w-full" />
                                            <InputError class="mt-2" :message="adjustmentForm.errors.quantity" />
                                        </div>
                                        <div>
                                            <InputLabel value="Roll count (optional)" />
                                            <TextInput v-model="adjustmentForm.roll_count" type="number" min="1" class="mt-1 block w-full" />
                                            <InputError class="mt-2" :message="adjustmentForm.errors.roll_count" />
                                        </div>
                                    </div>

                                    <div>
                                        <InputLabel value="Related work order (optional)" />
                                        <select
                                            v-model="adjustmentForm.work_order_id"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        >
                                            <option value="">None</option>
                                            <option v-for="workOrder in selectableWorkOrders" :key="workOrder.id" :value="workOrder.id">
                                                {{ workOrder.number }} — {{ workOrder.name }}
                                            </option>
                                        </select>
                                        <InputError class="mt-2" :message="adjustmentForm.errors.work_order_id" />
                                    </div>

                                    <div>
                                        <InputLabel value="Reference (optional)" />
                                        <TextInput v-model="adjustmentForm.reference" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="adjustmentForm.errors.reference" />
                                    </div>

                                    <div>
                                        <InputLabel value="Notes" />
                                        <textarea
                                            v-model="adjustmentForm.notes"
                                            rows="3"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        />
                                        <InputError class="mt-2" :message="adjustmentForm.errors.notes" />
                                    </div>

                                    <PrimaryButton :disabled="adjustmentForm.processing || labelItems.length === 0">Record adjustment</PrimaryButton>
                                </form>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Recent activity</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Work orders and manual adjustments are logged alongside all inventory changes.
                                </p>
                            </div>

                            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                                <div
                                    v-for="transaction in recentTransactions"
                                    :key="transaction.id"
                                    class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-start md:justify-between"
                                >
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ transaction.label_item.name }}</span>
                                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                {{ transaction.label_item.sku }}
                                            </span>
                                            <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="transactionTone(transaction)">
                                                {{ transaction.type }}
                                            </span>
                                            <span
                                                v-if="transaction.estimated"
                                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"
                                            >
                                                estimated
                                            </span>
                                            <span
                                                v-if="transaction.reason"
                                                class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                                            >
                                                {{ transaction.reason }}
                                            </span>
                                        </div>

                                         <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                             {{ transaction.inventory_delta > 0 ? '+' : '' }}{{ transaction.inventory_delta }} labels
                                             <span v-if="transaction.roll_count"> · {{ transaction.roll_count }} roll(s)</span>
                                             <span v-if="canViewCosts && transaction.total_cost !== null"> · Cost: {{ formatCurrency(transaction.total_cost) }}</span>
                                             <span v-if="transaction.reference"> · Ref: {{ transaction.reference }}</span>
                                             <span v-if="transaction.work_order"> · WO: {{ transaction.work_order.number }}</span>
                                             <span v-if="transaction.recorded_by"> · By: {{ transaction.recorded_by }}</span>
                                         </p>
                                         <p
                                             v-if="canViewCosts && transaction.cost_per_label !== null"
                                             class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                         >
                                             Cost per label at entry: {{ formatUnitCost(transaction.cost_per_label) }}
                                         </p>
                                         <p v-if="transaction.work_order" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                             <Link
                                                 :href="route('labels.work-orders.show', transaction.work_order.id)"
                                                class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                                            >
                                                {{ transaction.work_order.number }} — {{ transaction.work_order.name }}
                                            </Link>
                                        </p>
                                        <p v-if="transaction.notes" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                            {{ transaction.notes }}
                                        </p>
                                    </div>

                                    <p class="text-sm text-gray-400 dark:text-gray-500">{{ transaction.created_at }}</p>
                                </div>

                                <div
                                    v-if="recentTransactions.length === 0"
                                    class="px-5 py-10 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    No inventory transactions have been recorded yet.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Create label SKU</h3>

                            <form class="mt-4 space-y-4" @submit.prevent="submitItem">
                                <div>
                                    <InputLabel value="SKU" />
                                    <TextInput v-model="itemForm.sku" class="mt-1 block w-full" />
                                    <InputError class="mt-2" :message="itemForm.errors.sku" />
                                </div>

                                <div>
                                    <InputLabel value="Name" />
                                    <TextInput v-model="itemForm.name" class="mt-1 block w-full" />
                                    <InputError class="mt-2" :message="itemForm.errors.name" />
                                </div>

                                <div>
                                    <InputLabel value="Description" />
                                    <textarea
                                        v-model="itemForm.description"
                                        rows="3"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    />
                                    <InputError class="mt-2" :message="itemForm.errors.description" />
                                </div>

                                 <div>
                                     <InputLabel value="Low-stock threshold (optional)" />
                                     <TextInput v-model="itemForm.low_stock_threshold" type="number" min="0" class="mt-1 block w-full" />
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        Alert when on-hand inventory reaches or falls below this label count.
                                    </p>
                                     <InputError class="mt-2" :message="itemForm.errors.low_stock_threshold" />
                                 </div>

                                 <div v-if="canEditCosts">
                                     <InputLabel value="Cost per label (optional)" />
                                     <TextInput v-model="itemForm.cost_per_label" type="number" min="0" step="0.0001" class="mt-1 block w-full" />
                                     <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                         Admin-only cost used for per-SKU totals, on-hand inventory value, and monthly cost reporting.
                                     </p>
                                     <InputError class="mt-2" :message="itemForm.errors.cost_per_label" />
                                 </div>

                                 <PrimaryButton :disabled="itemForm.processing">Create SKU</PrimaryButton>
                             </form>
                         </div>

                        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Low-stock thresholds</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Set or clear the threshold used to flag a SKU when inventory is running low.
                            </p>

                            <form class="mt-4 space-y-4" @submit.prevent="submitThreshold">
                                <div>
                                    <InputLabel value="Label SKU" />
                                    <select
                                        v-model="thresholdForm.label_item_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        :disabled="labelItems.length === 0"
                                        @change="syncThresholdFromSelectedItem"
                                    >
                                        <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                    </select>
                                </div>

                                <div>
                                    <InputLabel value="Threshold" />
                                    <TextInput
                                        v-model="thresholdForm.low_stock_threshold"
                                        type="number"
                                        min="0"
                                        class="mt-1 block w-full"
                                        :disabled="labelItems.length === 0"
                                    />
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        Leave blank to disable low-stock alerts for this SKU.
                                    </p>
                                    <InputError class="mt-2" :message="thresholdForm.errors.low_stock_threshold" />
                                </div>

                                <div v-if="selectedThresholdItem" class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700 dark:bg-slate-900/60 dark:text-slate-200">
                                    <p>Current on hand: <span class="font-semibold">{{ selectedThresholdItem.current_quantity }}</span></p>
                                    <p class="mt-1">
                                        Current threshold:
                                        <span class="font-semibold">{{ selectedThresholdItem.low_stock_threshold ?? 'Not set' }}</span>
                                    </p>
                                </div>

                                <PrimaryButton :disabled="thresholdForm.processing || labelItems.length === 0">Save threshold</PrimaryButton>
                            </form>
                         </div>

                         <div
                             v-if="canEditCosts"
                             class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                         >
                             <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Label costs</h3>
                             <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                 Update the admin-only cost per label used by inventory value and open-job reporting.
                             </p>

                             <form class="mt-4 space-y-4" @submit.prevent="submitCost">
                                 <div>
                                     <InputLabel value="Label SKU" />
                                     <select
                                         v-model="costForm.label_item_id"
                                         class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                         :disabled="labelItems.length === 0"
                                         @change="syncCostFromSelectedItem"
                                     >
                                         <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                     </select>
                                 </div>

                                 <div>
                                     <InputLabel value="Cost per label" />
                                     <TextInput
                                         v-model="costForm.cost_per_label"
                                         type="number"
                                         min="0"
                                         step="0.0001"
                                         class="mt-1 block w-full"
                                         :disabled="labelItems.length === 0"
                                     />
                                     <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                         Leave blank to clear cost tracking for this SKU.
                                     </p>
                                     <InputError class="mt-2" :message="costForm.errors.cost_per_label" />
                                 </div>

                                 <div
                                     v-if="selectedCostItem"
                                     class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700 dark:bg-slate-900/60 dark:text-slate-200"
                                 >
                                     <p>Current cost: <span class="font-semibold">{{ formatUnitCost(selectedCostItem.cost_per_label) }}</span></p>
                                     <p class="mt-1">Current on-hand value: <span class="font-semibold">{{ formatCurrency(selectedCostItem.total_cost_on_hand) }}</span></p>
                                 </div>

                                 <PrimaryButton :disabled="costForm.processing || labelItems.length === 0">Save cost</PrimaryButton>
                             </form>
                         </div>

                         <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                             <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Receive labels</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Log incoming rolls and the total usable label count received.
                            </p>

                            <form class="mt-4 space-y-4" @submit.prevent="submitReceive">
                                <div>
                                    <InputLabel value="Label SKU" />
                                    <select
                                        v-model="receiveForm.label_item_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        :disabled="labelItems.length === 0"
                                    >
                                        <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="receiveForm.errors.label_item_id" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <InputLabel value="Total labels received" />
                                        <TextInput v-model="receiveForm.quantity" type="number" min="1" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="receiveForm.errors.quantity" />
                                    </div>
                                    <div>
                                        <InputLabel value="Roll count (optional)" />
                                        <TextInput v-model="receiveForm.roll_count" type="number" min="1" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="receiveForm.errors.roll_count" />
                                    </div>
                                </div>

                                <div>
                                    <InputLabel value="Reference (optional)" />
                                    <TextInput v-model="receiveForm.reference" class="mt-1 block w-full" />
                                    <InputError class="mt-2" :message="receiveForm.errors.reference" />
                                </div>

                                <div>
                                    <InputLabel value="Notes (optional)" />
                                    <textarea
                                        v-model="receiveForm.notes"
                                        rows="2"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    />
                                    <InputError class="mt-2" :message="receiveForm.errors.notes" />
                                </div>

                                <PrimaryButton :disabled="receiveForm.processing || labelItems.length === 0">Receive</PrimaryButton>
                            </form>
                        </div>

                        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Check out to production</h3>

                            <form class="mt-4 space-y-4" @submit.prevent="submitCheckout">
                                <div>
                                    <InputLabel value="Label SKU" />
                                    <select
                                        v-model="checkoutForm.label_item_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        :disabled="labelItems.length === 0"
                                    >
                                        <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="checkoutForm.errors.label_item_id" />
                                </div>

                                <div>
                                    <InputLabel value="Production work order (optional)" />
                                    <select
                                        v-model="checkoutForm.work_order_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    >
                                        <option value="">None</option>
                                        <option
                                            v-for="workOrder in selectableWorkOrders"
                                            :key="workOrder.id"
                                            :value="workOrder.id"
                                        >
                                            {{ workOrder.number }} — {{ workOrder.name }}
                                        </option>
                                    </select>
                                    <InputError class="mt-2" :message="checkoutForm.errors.work_order_id" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <InputLabel value="Labels needed" />
                                        <TextInput v-model="checkoutForm.quantity" type="number" min="1" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="checkoutForm.errors.quantity" />
                                    </div>
                                    <div>
                                        <InputLabel value="Roll count (optional)" />
                                        <TextInput v-model="checkoutForm.roll_count" type="number" min="1" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="checkoutForm.errors.roll_count" />
                                    </div>
                                </div>

                                <div>
                                    <InputLabel value="Reference (optional)" />
                                    <TextInput v-model="checkoutForm.reference" class="mt-1 block w-full" />
                                    <InputError class="mt-2" :message="checkoutForm.errors.reference" />
                                </div>

                                <div>
                                    <InputLabel value="Notes (optional)" />
                                    <textarea
                                        v-model="checkoutForm.notes"
                                        rows="2"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    />
                                    <InputError class="mt-2" :message="checkoutForm.errors.notes" />
                                </div>

                                <PrimaryButton :disabled="checkoutForm.processing || labelItems.length === 0">Check out</PrimaryButton>
                            </form>
                        </div>

                        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Return from production</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Record the estimated labels still usable when rolls come back from production.
                            </p>

                            <form class="mt-4 space-y-4" @submit.prevent="submitReturn">
                                <div>
                                    <InputLabel value="Label SKU" />
                                    <select
                                        v-model="returnForm.label_item_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        :disabled="labelItems.length === 0"
                                    >
                                        <option v-for="item in labelItems" :key="item.id" :value="item.id">{{ item.sku }} — {{ item.name }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="returnForm.errors.label_item_id" />
                                </div>

                                <div>
                                    <InputLabel value="Production work order (optional)" />
                                    <select
                                        v-model="returnForm.work_order_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    >
                                        <option value="">None</option>
                                        <option
                                            v-for="workOrder in selectableWorkOrders"
                                            :key="workOrder.id"
                                            :value="workOrder.id"
                                        >
                                            {{ workOrder.number }} — {{ workOrder.name }}
                                        </option>
                                    </select>
                                    <InputError class="mt-2" :message="returnForm.errors.work_order_id" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <InputLabel value="Estimated labels returned" />
                                        <TextInput v-model="returnForm.quantity" type="number" min="1" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="returnForm.errors.quantity" />
                                    </div>
                                    <div>
                                        <InputLabel value="Returned rolls (optional)" />
                                        <TextInput v-model="returnForm.roll_count" type="number" min="1" class="mt-1 block w-full" />
                                        <InputError class="mt-2" :message="returnForm.errors.roll_count" />
                                    </div>
                                </div>

                                <div>
                                    <InputLabel value="Reference (optional)" />
                                    <TextInput v-model="returnForm.reference" class="mt-1 block w-full" />
                                    <InputError class="mt-2" :message="returnForm.errors.reference" />
                                </div>

                                <div>
                                    <InputLabel value="Notes (optional)" />
                                    <textarea
                                        v-model="returnForm.notes"
                                        rows="2"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    />
                                    <InputError class="mt-2" :message="returnForm.errors.notes" />
                                </div>

                                <PrimaryButton :disabled="returnForm.processing || labelItems.length === 0">Return to inventory</PrimaryButton>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
