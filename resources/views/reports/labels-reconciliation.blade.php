<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Label Reconciliation Report</title>
        <style>
            body { font-family: Arial, sans-serif; color: #111827; margin: 2rem; }
            h1, h2, h3 { margin-bottom: 0.5rem; }
            p { margin: 0.25rem 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
            th, td { border: 1px solid #d1d5db; padding: 0.5rem; text-align: left; font-size: 0.9rem; }
            th { background: #f3f4f6; }
            .meta { margin-bottom: 1.5rem; }
            .actions { margin-bottom: 1.5rem; display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; }
            .actions button, .actions a, .actions input { padding: 0.6rem 1rem; }
            .actions button, .actions a { border: none; background: #111827; color: white; cursor: pointer; text-decoration: none; }
            .summary-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin: 1.5rem 0; }
            .summary-card { border: 1px solid #d1d5db; border-radius: 0.75rem; padding: 1rem; background: #f9fafb; }
            .summary-card strong { display: block; font-size: 1.25rem; margin-top: 0.35rem; }
            @media print {
                .actions { display: none; }
                body { margin: 0.5rem; }
            }
        </style>
    </head>
    <body>
        <div class="actions">
            <button onclick="window.print()">Print report</button>
        </div>

        <div class="meta">
            <h1>Label Reconciliation Report</h1>
            <p>Generated: {{ $generatedAt->toDateTimeString() }}</p>
            <p>Reporting range: {{ $from->toDateString() }} to {{ $to->toDateString() }}</p>
            @if ($showCosts)
                <p>Total on-hand cost: ${{ number_format((float) $totalCostOnHand, 2) }}</p>
            @endif
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <span>Tracked SKUs</span>
                <strong>{{ $items->count() }}</strong>
            </div>
            <div class="summary-card">
                <span>Labels on hand</span>
                <strong>{{ $items->sum('current_quantity') }}</strong>
            </div>
            <div class="summary-card">
                <span>Adjustments in range</span>
                <strong>{{ $adjustments->count() }}</strong>
            </div>
            @if ($showCosts)
                <div class="summary-card">
                    <span>Inventory value</span>
                    <strong>${{ number_format((float) $totalCostOnHand, 2) }}</strong>
                </div>
            @endif
        </div>

        <h2>Inventory Summary by SKU</h2>
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Name</th>
                    <th>Current On Hand</th>
                    @if ($showCosts)
                        <th>Cost / Label</th>
                        <th>Total On Hand Cost</th>
                    @endif
                    <th>Received</th>
                    <th>Checked Out</th>
                    <th>Returned</th>
                    <th>Adjustments</th>
                    <th>Net Change</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item['sku'] }}</td>
                        <td>{{ $item['name'] }}</td>
                        <td>{{ $item['current_quantity'] }}</td>
                        @if ($showCosts)
                            <td>
                                {{ $item['cost_per_label'] !== null ? '$'.number_format((float) $item['cost_per_label'], 4) : '—' }}
                            </td>
                            <td>
                                {{ $item['total_cost_on_hand'] !== null ? '$'.number_format((float) $item['total_cost_on_hand'], 2) : '—' }}
                            </td>
                        @endif
                        <td>{{ $item['received'] }}</td>
                        <td>{{ $item['checked_out'] }}</td>
                        <td>{{ $item['returned'] }}</td>
                        <td>{{ $item['adjustments'] }}</td>
                        <td>{{ $item['net_change'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showCosts ? 10 : 8 }}">No label inventory found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h2>Adjustments in Range</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>SKU</th>
                    <th>Reason</th>
                    <th>Delta</th>
                    @if ($showCosts)
                        <th>Cost / Label</th>
                        <th>Total Cost Impact</th>
                    @endif
                    <th>Reference</th>
                    <th>Recorded By</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($adjustments as $transaction)
                    <tr>
                        <td>{{ optional($transaction->created_at)->toDateTimeString() }}</td>
                        <td>{{ $transaction->labelItem?->sku }}</td>
                        <td>{{ $transaction->reason }}</td>
                        <td>{{ $transaction->inventory_delta }}</td>
                        @if ($showCosts)
                            <td>
                                {{ $transaction->cost_per_label_snapshot !== null ? '$'.number_format((float) $transaction->cost_per_label_snapshot, 4) : '—' }}
                            </td>
                            <td>
                                {{ $transaction->cost_per_label_snapshot !== null ? '$'.number_format(abs($transaction->inventory_delta) * (float) $transaction->cost_per_label_snapshot, 2) : '—' }}
                            </td>
                        @endif
                        <td>{{ $transaction->reference }}</td>
                        <td>{{ $transaction->user?->name }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showCosts ? 8 : 6 }}">No adjustments recorded in this range.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h2>Recent Transactions</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>SKU</th>
                    <th>Delta</th>
                    @if ($showCosts)
                        <th>Cost / Label</th>
                        <th>Total Cost</th>
                    @endif
                    <th>Work Order</th>
                    <th>Reference</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $transaction)
                    <tr>
                        <td>{{ optional($transaction->created_at)->toDateTimeString() }}</td>
                        <td>{{ $transaction->type }}</td>
                        <td>{{ $transaction->labelItem?->sku }}</td>
                        <td>{{ $transaction->inventory_delta }}</td>
                        @if ($showCosts)
                            <td>
                                {{ $transaction->cost_per_label_snapshot !== null ? '$'.number_format((float) $transaction->cost_per_label_snapshot, 4) : '—' }}
                            </td>
                            <td>
                                {{ $transaction->cost_per_label_snapshot !== null ? '$'.number_format($transaction->quantity * (float) $transaction->cost_per_label_snapshot, 2) : '—' }}
                            </td>
                        @endif
                        <td>{{ $transaction->workOrder?->number }}</td>
                        <td>{{ $transaction->reference }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showCosts ? 8 : 6 }}">No transactions recorded in this range.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </body>
</html>
