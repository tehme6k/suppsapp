<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLabelCycleCountRequest;
use App\Http\Requests\StoreLabelInventoryMovementRequest;
use App\Http\Requests\StoreLabelItemRequest;
use App\Http\Requests\StoreLabelWorkOrderRequest;
use App\Http\Requests\UpdateLabelItemCostRequest;
use App\Http\Requests\UpdateLabelItemThresholdRequest;
use App\Models\LabelInventoryTransaction;
use App\Models\LabelItem;
use App\Models\LabelWorkOrder;
use App\Services\LabelInventoryManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LabelInventoryController extends Controller
{
    public function __construct(
        private readonly LabelInventoryManager $labelInventoryManager,
    ) {
    }

    /**
     * Display the label inventory dashboard.
     */
    public function index(Request $request): Response
    {
        $canViewCosts = $this->canViewCosts($request);

        $labelItemCollection = LabelItem::query()
            ->orderBy('name')
            ->get();

        $labelItems = $labelItemCollection
            ->map(fn (LabelItem $item) => $this->serializeLabelItem($item, $canViewCosts))
            ->values();

        $recentTransactions = LabelInventoryTransaction::query()
            ->with(['labelItem:id,sku,name,cost_per_label', 'user:id,name', 'workOrder:id,number,name,status'])
            ->latest()
            ->take(12)
            ->get()
            ->map(fn (LabelInventoryTransaction $transaction) => $this->serializeTransaction($transaction, $canViewCosts))
            ->values();

        return Inertia::render('Labels/Index', [
            'summary' => [
                'totalLabelsOnHand' => $labelItemCollection->sum('current_quantity'),
                'trackedSkus' => $labelItemCollection->count(),
                'lowStockSkus' => $labelItemCollection->filter(fn (LabelItem $item) => $item->isLowStock())->count(),
                'openWorkOrders' => LabelWorkOrder::query()->where('status', 'open')->count(),
                'closedWorkOrders' => LabelWorkOrder::query()->where('status', 'closed')->count(),
                'recentEstimatedReturns' => LabelInventoryTransaction::query()
                    ->where('type', 'return')
                    ->where('estimated', true)
                    ->count(),
                'totalCostOnHand' => $canViewCosts
                    ? round(
                        $labelItemCollection->sum(
                            fn (LabelItem $item) => $item->current_quantity * (float) ($item->cost_per_label ?? 0)
                        ),
                        2,
                    )
                    : null,
            ],
            'labelItems' => $labelItems,
            'workOrders' => LabelWorkOrder::query()
                ->latest()
                ->get()
                ->map(fn (LabelWorkOrder $workOrder) => [
                    'id' => $workOrder->id,
                    'number' => $workOrder->number,
                    'name' => $workOrder->name,
                    'status' => $workOrder->status,
                    'notes' => $workOrder->notes,
                    'created_at' => optional($workOrder->created_at)?->toDateTimeString(),
                ])
                ->values(),
            'selectableWorkOrders' => LabelWorkOrder::query()
                ->where('status', 'open')
                ->latest()
                ->get()
                ->map(fn (LabelWorkOrder $workOrder) => [
                    'id' => $workOrder->id,
                    'number' => $workOrder->number,
                    'name' => $workOrder->name,
                    'status' => $workOrder->status,
                    'notes' => $workOrder->notes,
                    'created_at' => optional($workOrder->created_at)?->toDateTimeString(),
                ])
                ->values(),
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /**
     * Store a new label item.
     */
    public function storeItem(StoreLabelItemRequest $request): RedirectResponse
    {
        LabelItem::query()->create($request->validated() + [
            'current_quantity' => 0,
            'is_active' => true,
        ]);

        return to_route('labels.index')->with('success', 'Label SKU created.');
    }

    /**
     * Update the low-stock threshold for a label SKU.
     */
    public function updateItemThreshold(UpdateLabelItemThresholdRequest $request, LabelItem $labelItem): RedirectResponse
    {
        $labelItem->update($request->validated());

        return to_route('labels.index')->with('success', 'Low-stock threshold updated.');
    }

    /**
     * Update the cost for a label SKU.
     */
    public function updateItemCost(UpdateLabelItemCostRequest $request, LabelItem $labelItem): RedirectResponse
    {
        $labelItem->update($request->validated());

        return to_route('labels.index')->with('success', 'Label cost updated.');
    }

    /**
     * Record a received label inventory transaction.
     */
    public function receive(StoreLabelInventoryMovementRequest $request): RedirectResponse
    {
        $this->labelInventoryManager->receive(
            labelItemId: (int) $request->integer('label_item_id'),
            quantity: (int) $request->integer('quantity'),
            rollCount: $request->integer('roll_count') ?: null,
            workOrderId: $request->integer('work_order_id') ?: null,
            reason: $request->input('reason'),
            reference: $request->string('reference')->toString(),
            notes: $request->string('notes')->toString(),
            user: $request->user(),
        );

        return to_route('labels.index')->with('success', 'Labels received into inventory.');
    }

    /**
     * Record a label checkout to production.
     */
    public function checkout(StoreLabelInventoryMovementRequest $request): RedirectResponse
    {
        $this->labelInventoryManager->checkout(
            labelItemId: (int) $request->integer('label_item_id'),
            quantity: (int) $request->integer('quantity'),
            rollCount: $request->integer('roll_count') ?: null,
            workOrderId: $request->integer('work_order_id') ?: null,
            reason: $request->input('reason'),
            reference: $request->string('reference')->toString(),
            notes: $request->string('notes')->toString(),
            user: $request->user(),
        );

        return to_route('labels.index')->with('success', 'Labels checked out to production.');
    }

    /**
     * Record an estimated label return from production.
     */
    public function returnToInventory(StoreLabelInventoryMovementRequest $request): RedirectResponse
    {
        $this->labelInventoryManager->returnToInventory(
            labelItemId: (int) $request->integer('label_item_id'),
            quantity: (int) $request->integer('quantity'),
            rollCount: $request->integer('roll_count') ?: null,
            workOrderId: $request->integer('work_order_id') ?: null,
            reason: $request->input('reason'),
            reference: $request->string('reference')->toString(),
            notes: $request->string('notes')->toString(),
            user: $request->user(),
        );

        return to_route('labels.index')->with('success', 'Estimated return added back to inventory.');
    }

    /**
     * Store a new production work order.
     */
    public function storeWorkOrder(StoreLabelWorkOrderRequest $request): RedirectResponse
    {
        LabelWorkOrder::query()->create($request->validated());

        return to_route('labels.index')->with('success', 'Work order created.');
    }

    /**
     * Show the production history for a work order.
     */
    public function showWorkOrder(Request $request, LabelWorkOrder $workOrder): Response
    {
        $canViewCosts = $this->canViewCosts($request);

        $workOrder->load([
            'transactions.labelItem:id,sku,name,cost_per_label',
            'transactions.user:id,name',
        ]);

        $transactions = $workOrder->transactions
            ->sortByDesc('created_at')
            ->values()
            ->map(fn (LabelInventoryTransaction $transaction) => $this->serializeTransaction($transaction, $canViewCosts));

        $labelSummary = $workOrder->transactions
            ->groupBy('label_item_id')
            ->map(function ($group) use ($canViewCosts) {
                /** @var LabelInventoryTransaction $first */
                $first = $group->first();
                $currentlyOnJob = max(0, -$group->sum('inventory_delta'));
                $costPerLabel = $canViewCosts ? $this->itemCost($first->labelItem) : null;

                return [
                    'label_item' => [
                        'sku' => $first->labelItem?->sku,
                        'name' => $first->labelItem?->name,
                    ],
                    'checked_out' => $group->where('type', 'checkout')->sum('quantity'),
                    'returned' => $group->where('type', 'return')->sum('quantity'),
                    'net_used' => abs($group->sum('inventory_delta')),
                    'currently_on_job' => $currentlyOnJob,
                    'cost_per_label' => $costPerLabel,
                    'current_total_cost' => $canViewCosts
                        ? $this->calculateTotalCost($currentlyOnJob, $costPerLabel)
                        : null,
                ];
            })
            ->values();

        return Inertia::render('Labels/WorkOrders/Show', [
            'workOrder' => [
                'id' => $workOrder->id,
                'number' => $workOrder->number,
                'name' => $workOrder->name,
                'status' => $workOrder->status,
                'notes' => $workOrder->notes,
                'created_at' => optional($workOrder->created_at)?->toDateTimeString(),
                'updated_at' => optional($workOrder->updated_at)?->toDateTimeString(),
            ],
            'summary' => [
                'transactions' => $workOrder->transactions->count(),
                'labelsCheckedOut' => $workOrder->transactions->where('type', 'checkout')->sum('quantity'),
                'labelsReturned' => $workOrder->transactions->where('type', 'return')->sum('quantity'),
                'adjustments' => $workOrder->transactions->where('type', 'adjustment')->sum('inventory_delta'),
                'currentlyOnJob' => max(0, -$workOrder->transactions->sum('inventory_delta')),
                'totalAssignedCost' => $canViewCosts
                    ? round(
                        $labelSummary->sum(fn (array $item) => (float) ($item['current_total_cost'] ?? 0)),
                        2,
                    )
                    : null,
            ],
            'labelSummary' => $labelSummary,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Close a work order.
     */
    public function closeWorkOrder(LabelWorkOrder $workOrder): RedirectResponse
    {
        $workOrder->update(['status' => 'closed']);

        return back()->with('success', 'Work order closed.');
    }

    /**
     * Reopen a work order.
     */
    public function reopenWorkOrder(LabelWorkOrder $workOrder): RedirectResponse
    {
        $workOrder->update(['status' => 'open']);

        return back()->with('success', 'Work order reopened.');
    }

    /**
     * Record a manual label inventory adjustment or cycle count reconciliation.
     */
    public function adjust(StoreLabelInventoryMovementRequest $request): RedirectResponse
    {
        $quantity = (int) $request->integer('quantity');
        $reason = (string) $request->input('reason', 'other');
        $direction = (string) $request->input('direction', 'increase');
        $delta = $direction === 'decrease' ? -$quantity : $quantity;

        $this->labelInventoryManager->adjust(
            labelItemId: (int) $request->integer('label_item_id'),
            quantity: $quantity,
            delta: $delta,
            rollCount: $request->integer('roll_count') ?: null,
            workOrderId: $request->integer('work_order_id') ?: null,
            reason: $reason,
            reference: $request->string('reference')->toString(),
            notes: $request->string('notes')->toString(),
            user: $request->user(),
        );

        return to_route('labels.index')->with('success', 'Inventory adjustment recorded.');
    }

    /**
     * Reconcile inventory based on a physical cycle count.
     */
    public function cycleCount(StoreLabelCycleCountRequest $request): RedirectResponse
    {
        $transaction = $this->labelInventoryManager->cycleCount(
            labelItemId: (int) $request->integer('label_item_id'),
            countedQuantity: (int) $request->integer('counted_quantity'),
            rollCount: $request->integer('roll_count') ?: null,
            workOrderId: $request->integer('work_order_id') ?: null,
            reference: $request->string('reference')->toString(),
            notes: $request->string('notes')->toString(),
            user: $request->user(),
        );

        return to_route('labels.index')->with(
            'success',
            $transaction === null
                ? 'Cycle count matched current inventory. No adjustment was needed.'
                : 'Cycle count recorded and inventory reconciled.'
        );
    }

    /**
     * Display a printable reconciliation report for label inventory.
     */
    public function reconciliationReport(Request $request): View
    {
        $canViewCosts = $this->canViewCosts($request);
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = array_key_exists('from', $validated) && $validated['from'] !== null
            ? Carbon::parse((string) $validated['from'])->startOfDay()
            : now()->subDays(30)->startOfDay();
        $to = array_key_exists('to', $validated) && $validated['to'] !== null
            ? Carbon::parse((string) $validated['to'])->endOfDay()
            : now()->endOfDay();

        $transactions = LabelInventoryTransaction::query()
            ->with(['labelItem:id,sku,name,cost_per_label', 'user:id,name', 'workOrder:id,number,name'])
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')
            ->get();

        $items = LabelItem::query()
            ->orderBy('name')
            ->get()
            ->map(function (LabelItem $item) use ($transactions, $canViewCosts) {
                $itemTransactions = $transactions->where('label_item_id', $item->id);
                $costPerLabel = $canViewCosts ? $this->itemCost($item) : null;

                return [
                    'sku' => $item->sku,
                    'name' => $item->name,
                    'current_quantity' => $item->current_quantity,
                    'received' => $itemTransactions->where('type', 'receive')->sum('quantity'),
                    'checked_out' => $itemTransactions->where('type', 'checkout')->sum('quantity'),
                    'returned' => $itemTransactions->where('type', 'return')->sum('quantity'),
                    'adjustments' => $itemTransactions->where('type', 'adjustment')->sum('inventory_delta'),
                    'net_change' => $itemTransactions->sum('inventory_delta'),
                    'cost_per_label' => $costPerLabel,
                    'total_cost_on_hand' => $canViewCosts
                        ? $this->calculateTotalCost($item->current_quantity, $costPerLabel)
                        : null,
                ];
            });

        return view('reports.labels-reconciliation', [
            'generatedAt' => now(),
            'from' => $from,
            'to' => $to,
            'items' => $items,
            'adjustments' => $transactions->where('type', 'adjustment')->values(),
            'transactions' => $transactions->take(20)->values(),
            'showCosts' => $canViewCosts,
            'totalCostOnHand' => $canViewCosts
                ? round($items->sum(fn (array $item) => (float) ($item['total_cost_on_hand'] ?? 0)), 2)
                : null,
        ]);
    }

    /**
     * Display a monthly cost report for inventory and open work orders.
     */
    public function monthlyCostReport(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = array_key_exists('month', $validated) && $validated['month'] !== null
            ? Carbon::createFromFormat('Y-m', (string) $validated['month'])->startOfMonth()
            : now()->startOfMonth();
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $inventoryItems = LabelItem::query()
            ->orderBy('name')
            ->get()
            ->map(function (LabelItem $item) {
                $costPerLabel = $this->itemCost($item);

                return [
                    'sku' => $item->sku,
                    'name' => $item->name,
                    'current_quantity' => $item->current_quantity,
                    'cost_per_label' => $costPerLabel,
                    'total_cost' => $this->calculateTotalCost($item->current_quantity, $costPerLabel),
                ];
            })
            ->values();

        $openWorkOrders = LabelWorkOrder::query()
            ->where('status', 'open')
            ->with(['transactions.labelItem:id,sku,name,cost_per_label'])
            ->orderBy('number')
            ->get()
            ->map(function (LabelWorkOrder $workOrder) {
                $labels = $workOrder->transactions
                    ->groupBy('label_item_id')
                    ->map(function ($group) {
                        /** @var LabelInventoryTransaction $first */
                        $first = $group->first();
                        $outstandingQuantity = max(0, -$group->sum('inventory_delta'));
                        $costPerLabel = $this->itemCost($first->labelItem);

                        return [
                            'sku' => $first->labelItem?->sku,
                            'name' => $first->labelItem?->name,
                            'quantity' => $outstandingQuantity,
                            'cost_per_label' => $costPerLabel,
                            'total_cost' => $this->calculateTotalCost($outstandingQuantity, $costPerLabel),
                        ];
                    })
                    ->filter(fn (array $label) => $label['quantity'] > 0)
                    ->values();

                return [
                    'id' => $workOrder->id,
                    'number' => $workOrder->number,
                    'name' => $workOrder->name,
                    'label_count' => $labels->sum('quantity'),
                    'total_cost' => round($labels->sum(fn (array $label) => (float) ($label['total_cost'] ?? 0)), 2),
                    'labels' => $labels,
                ];
            })
            ->filter(fn (array $workOrder) => $workOrder['label_count'] > 0)
            ->values();

        $monthlyTransactions = LabelInventoryTransaction::query()
            ->with(['labelItem:id,sku,name,cost_per_label', 'workOrder:id,number,name,status'])
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->get();

        $monthlyMovementSummary = $monthlyTransactions
            ->groupBy('type')
            ->map(function ($group, string $type) {
                return [
                    'type' => $type,
                    'quantity' => $group->sum('quantity'),
                    'inventory_delta' => $group->sum('inventory_delta'),
                    'total_cost' => round(
                        $group->sum(function (LabelInventoryTransaction $transaction) {
                            $costPerLabel = $transaction->cost_per_label_snapshot !== null
                                ? (float) $transaction->cost_per_label_snapshot
                                : $this->itemCost($transaction->labelItem);

                            return $transaction->quantity * ($costPerLabel ?? 0);
                        }),
                        2,
                    ),
                ];
            })
            ->values();

        return view('reports.labels-monthly-cost', [
            'generatedAt' => now(),
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'inventoryItems' => $inventoryItems,
            'openWorkOrders' => $openWorkOrders,
            'monthlyMovementSummary' => $monthlyMovementSummary,
            'inventoryTotalCost' => round($inventoryItems->sum(fn (array $item) => (float) ($item['total_cost'] ?? 0)), 2),
            'openWorkOrdersTotalCost' => round($openWorkOrders->sum(fn (array $item) => (float) ($item['total_cost'] ?? 0)), 2),
        ]);
    }

    /**
     * Determine whether the current request can view cost information.
     */
    private function canViewCosts(Request $request): bool
    {
        return $request->user()?->hasRole('admin') ?? false;
    }

    /**
     * Transform a label item for frontend responses.
     *
     * @return array<string, mixed>
     */
    private function serializeLabelItem(LabelItem $item, bool $canViewCosts): array
    {
        $costPerLabel = $canViewCosts ? $this->itemCost($item) : null;

        return [
            'id' => $item->id,
            'sku' => $item->sku,
            'name' => $item->name,
            'description' => $item->description,
            'current_quantity' => $item->current_quantity,
            'low_stock_threshold' => $item->low_stock_threshold,
            'is_low_stock' => $item->isLowStock(),
            'is_active' => $item->is_active,
            'updated_at' => optional($item->updated_at)?->toDateTimeString(),
            'cost_per_label' => $costPerLabel,
            'total_cost_on_hand' => $canViewCosts
                ? $this->calculateTotalCost($item->current_quantity, $costPerLabel)
                : null,
        ];
    }

    /**
     * Transform a label transaction for frontend responses.
     *
     * @return array<string, mixed>
     */
    private function serializeTransaction(LabelInventoryTransaction $transaction, bool $canViewCosts): array
    {
        $costPerLabel = $canViewCosts
            ? ($transaction->cost_per_label_snapshot !== null
                ? (float) $transaction->cost_per_label_snapshot
                : $this->itemCost($transaction->labelItem))
            : null;

        return [
            'id' => $transaction->id,
            'type' => $transaction->type,
            'quantity' => $transaction->quantity,
            'inventory_delta' => $transaction->inventory_delta,
            'roll_count' => $transaction->roll_count,
            'estimated' => $transaction->estimated,
            'reason' => $transaction->reason,
            'reference' => $transaction->reference,
            'notes' => $transaction->notes,
            'created_at' => optional($transaction->created_at)?->toDateTimeString(),
            'label_item' => [
                'sku' => $transaction->labelItem?->sku,
                'name' => $transaction->labelItem?->name,
            ],
            'work_order' => $transaction->workOrder
                ? [
                    'id' => $transaction->workOrder->id,
                    'number' => $transaction->workOrder->number,
                    'name' => $transaction->workOrder->name,
                    'status' => $transaction->workOrder->status,
                ]
                : null,
            'recorded_by' => $transaction->user?->name,
            'cost_per_label' => $costPerLabel,
            'total_cost' => $canViewCosts
                ? $this->calculateTotalCost($transaction->quantity, $costPerLabel)
                : null,
        ];
    }

    /**
     * Normalize a label item's stored cost value.
     */
    private function itemCost(?LabelItem $labelItem): ?float
    {
        if ($labelItem === null || $labelItem->cost_per_label === null) {
            return null;
        }

        return (float) $labelItem->cost_per_label;
    }

    /**
     * Calculate a total label cost from quantity and unit cost.
     */
    private function calculateTotalCost(int $quantity, ?float $costPerLabel): ?float
    {
        if ($costPerLabel === null) {
            return null;
        }

        return round($quantity * $costPerLabel, 2);
    }
}
