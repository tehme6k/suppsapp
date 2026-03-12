<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Monthly Label Cost Report</title>
        <style>
            body { font-family: Arial, sans-serif; color: #111827; margin: 2rem; }
            h1, h2, h3 { margin-bottom: 0.5rem; }
            p { margin: 0.25rem 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
            th, td { border: 1px solid #d1d5db; padding: 0.5rem; text-align: left; font-size: 0.9rem; vertical-align: top; }
            th { background: #f3f4f6; }
            .meta { margin-bottom: 1.5rem; }
            .actions { margin-bottom: 1.5rem; display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; }
            .actions button, .actions a, .actions input { padding: 0.6rem 1rem; }
            .actions button, .actions a { border: none; background: #111827; color: white; cursor: pointer; text-decoration: none; }
            .summary-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin: 1.5rem 0; }
            .summary-card { border: 1px solid #d1d5db; border-radius: 0.75rem; padding: 1rem; background: #f9fafb; }
            .summary-card strong { display: block; font-size: 1.25rem; margin-top: 0.35rem; }
            .nested-list { margin: 0; padding-left: 1.25rem; }
            @media print {
                .actions { display: none; }
                body { margin: 0.5rem; }
            }
        </style>
    </head>
    <body>
        <form class="actions" method="GET" action="{{ route('labels.monthly-report') }}">
            <button type="button" onclick="window.print()">Print report</button>
            <label>
                <span style="display: block; font-size: 0.85rem; margin-bottom: 0.25rem;">Month</span>
                <input type="month" name="month" value="{{ $month->format('Y-m') }}">
            </label>
            <button type="submit">Update</button>
        </form>

        <div class="meta">
            <h1>Monthly Label Cost Report</h1>
            <p>Generated: {{ $generatedAt->toDateTimeString() }}</p>
            <p>Month: {{ $month->format('F Y') }}</p>
            <p>Reporting range: {{ $from->toDateString() }} to {{ $to->toDateString() }}</p>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <span>Inventory value on hand</span>
                <strong>${{ number_format((float) $inventoryTotalCost, 2) }}</strong>
            </div>
            <div class="summary-card">
                <span>Value on open jobs</span>
                <strong>${{ number_format((float) $openWorkOrdersTotalCost, 2) }}</strong>
            </div>
            <div class="summary-card">
                <span>Combined tracked value</span>
                <strong>${{ number_format((float) ($inventoryTotalCost + $openWorkOrdersTotalCost), 2) }}</strong>
            </div>
            <div class="summary-card">
                <span>Open work orders with labels</span>
                <strong>{{ $openWorkOrders->count() }}</strong>
            </div>
        </div>

        <h2>Inventory Cost by SKU</h2>
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Name</th>
                    <th>Labels On Hand</th>
                    <th>Cost / Label</th>
                    <th>Total Cost</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inventoryItems as $item)
                    <tr>
                        <td>{{ $item['sku'] }}</td>
                        <td>{{ $item['name'] }}</td>
                        <td>{{ $item['current_quantity'] }}</td>
                        <td>{{ $item['cost_per_label'] !== null ? '$'.number_format((float) $item['cost_per_label'], 4) : '—' }}</td>
                        <td>{{ $item['total_cost'] !== null ? '$'.number_format((float) $item['total_cost'], 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No label inventory found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h2>Labels Currently Assigned to Open Jobs</h2>
        <table>
            <thead>
                <tr>
                    <th>Work Order</th>
                    <th>Outstanding Labels</th>
                    <th>Total Cost</th>
                    <th>SKU Breakdown</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($openWorkOrders as $workOrder)
                    <tr>
                        <td>{{ $workOrder['number'] }} — {{ $workOrder['name'] }}</td>
                        <td>{{ $workOrder['label_count'] }}</td>
                        <td>${{ number_format((float) $workOrder['total_cost'], 2) }}</td>
                        <td>
                            <ul class="nested-list">
                                @foreach ($workOrder['labels'] as $label)
                                    <li>
                                        {{ $label['sku'] }} — {{ $label['quantity'] }} labels
                                        @if ($label['cost_per_label'] !== null)
                                            at ${{ number_format((float) $label['cost_per_label'], 4) }}/label
                                            (${{ number_format((float) $label['total_cost'], 2) }})
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No open work orders currently have labels assigned.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h2>Monthly Movement Cost Summary</h2>
        <table>
            <thead>
                <tr>
                    <th>Movement Type</th>
                    <th>Quantity</th>
                    <th>Net Inventory Delta</th>
                    <th>Total Cost</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($monthlyMovementSummary as $movement)
                    <tr>
                        <td>{{ ucfirst($movement['type']) }}</td>
                        <td>{{ $movement['quantity'] }}</td>
                        <td>{{ $movement['inventory_delta'] }}</td>
                        <td>${{ number_format((float) $movement['total_cost'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No label transactions were recorded during this month.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </body>
</html>
