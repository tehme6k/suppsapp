<?php

use App\Models\LabelItem;
use App\Models\User;
use App\Models\LabelWorkOrder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
});

test('authenticated users can view the label inventory screen', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('labels.index'));

    $response->assertOk();
});

test('users can create a label sku', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('labels.items.store'), [
            'sku' => 'LBL-BERRY-001',
            'name' => 'Berry Blast Label',
            'description' => 'Primary label for Berry Blast jars',
            'low_stock_threshold' => 1200,
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'sku' => 'LBL-BERRY-001',
        'name' => 'Berry Blast Label',
        'current_quantity' => 0,
        'low_stock_threshold' => 1200,
    ]);
});

test('admins can create a label sku with cost per label', function () {
    Role::findOrCreate('admin');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $response = $this
        ->actingAs($user)
        ->post(route('labels.items.store'), [
            'sku' => 'LBL-COST-001',
            'name' => 'Costed Label',
            'cost_per_label' => '0.0455',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'sku' => 'LBL-COST-001',
        'cost_per_label' => '0.0455',
    ]);
});

test('non admins can not submit cost per label when creating a sku', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('labels.index'))
        ->post(route('labels.items.store'), [
            'sku' => 'LBL-BLOCKED-COST',
            'name' => 'Blocked Cost',
            'cost_per_label' => '0.0350',
        ]);

    $response
        ->assertSessionHasErrors('cost_per_label')
        ->assertRedirect(route('labels.index'));

    $this->assertDatabaseMissing('label_items', [
        'sku' => 'LBL-BLOCKED-COST',
    ]);
});

test('users can update low stock thresholds for existing skus', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'low_stock_threshold' => null,
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('labels.items.threshold.update', $labelItem), [
            'low_stock_threshold' => 900,
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'low_stock_threshold' => 900,
    ]);
});

test('admins can update label costs for existing skus', function () {
    Role::findOrCreate('admin');

    $user = User::factory()->create();
    $user->assignRole('admin');
    $labelItem = LabelItem::factory()->create([
        'cost_per_label' => null,
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('labels.items.cost.update', $labelItem), [
            'cost_per_label' => '0.0612',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'cost_per_label' => '0.0612',
    ]);
});

test('non admins can not update label costs', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'cost_per_label' => '0.0250',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('labels.items.cost.update', $labelItem), [
            'cost_per_label' => '0.0612',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'cost_per_label' => '0.0250',
    ]);
});

test('users can receive labels into inventory', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 0,
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.receive.store'), [
            'label_item_id' => $labelItem->id,
            'quantity' => 5000,
            'roll_count' => 5,
            'reference' => 'PO-1001',
            'notes' => 'Morning receiving batch',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 5000,
    ]);

    $this->assertDatabaseHas('label_inventory_transactions', [
        'label_item_id' => $labelItem->id,
        'type' => 'receive',
        'quantity' => 5000,
        'inventory_delta' => 5000,
        'estimated' => false,
    ]);
});

test('users can check labels out to production when enough inventory exists', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 8000,
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.checkout.store'), [
            'label_item_id' => $labelItem->id,
            'quantity' => 2500,
            'roll_count' => 2,
            'reference' => 'BATCH-42',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 5500,
    ]);

    $this->assertDatabaseHas('label_inventory_transactions', [
        'label_item_id' => $labelItem->id,
        'type' => 'checkout',
        'quantity' => 2500,
        'inventory_delta' => -2500,
        'estimated' => false,
    ]);
});

test('users can not check out more labels than are on hand', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 1200,
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('labels.index'))
        ->post(route('labels.checkout.store'), [
            'label_item_id' => $labelItem->id,
            'quantity' => 5000,
        ]);

    $response
        ->assertSessionHasErrors('quantity')
        ->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 1200,
    ]);
});

test('users can record estimated label returns', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 3000,
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.return.store'), [
            'label_item_id' => $labelItem->id,
            'quantity' => 850,
            'roll_count' => 1,
            'reference' => 'BATCH-42',
            'notes' => 'Estimated remaining labels after waste',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 3850,
    ]);

    $this->assertDatabaseHas('label_inventory_transactions', [
        'label_item_id' => $labelItem->id,
        'type' => 'return',
        'quantity' => 850,
        'inventory_delta' => 850,
        'estimated' => true,
    ]);
});

test('users can create work orders for production label activity', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('labels.work-orders.store'), [
            'number' => 'WO-2048',
            'name' => 'Berry Blast Production Run',
            'status' => 'open',
            'notes' => 'Afternoon production batch',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_work_orders', [
        'number' => 'WO-2048',
        'name' => 'Berry Blast Production Run',
        'status' => 'open',
    ]);
});

test('label issue and return dropdowns only receive open work orders', function () {
    $user = User::factory()->create();

    $openWorkOrder = LabelWorkOrder::query()->create([
        'number' => 'WO-OPEN-1',
        'name' => 'Open Run',
        'status' => 'open',
    ]);

    LabelWorkOrder::query()->create([
        'number' => 'WO-CLOSED-1',
        'name' => 'Closed Run',
        'status' => 'closed',
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('labels.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Labels/Index')
            ->has('workOrders', 2)
            ->has('selectableWorkOrders', 1)
            ->where('selectableWorkOrders.0.id', $openWorkOrder->id)
            ->where('selectableWorkOrders.0.status', 'open')
        );
});

test('users can link checkouts to a production work order', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 6000,
    ]);
    $workOrder = LabelWorkOrder::query()->create([
        'number' => 'WO-3001',
        'name' => 'Mango Production Run',
        'status' => 'open',
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.checkout.store'), [
            'label_item_id' => $labelItem->id,
            'work_order_id' => $workOrder->id,
            'quantity' => 1400,
            'reference' => 'LINE-A',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_inventory_transactions', [
        'label_item_id' => $labelItem->id,
        'work_order_id' => $workOrder->id,
        'type' => 'checkout',
        'inventory_delta' => -1400,
    ]);
});

test('users can reconcile inventory from a counted cycle count', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 5000,
    ]);
    $workOrder = LabelWorkOrder::query()->create([
        'number' => 'WO-COUNT-1',
        'name' => 'Cycle Count Review',
        'status' => 'open',
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.cycle-count.store'), [
            'label_item_id' => $labelItem->id,
            'counted_quantity' => 4725,
            'roll_count' => 4,
            'work_order_id' => $workOrder->id,
            'reference' => 'COUNT-0312',
            'notes' => 'Count after line cleanup',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 4725,
    ]);

    $this->assertDatabaseHas('label_inventory_transactions', [
        'label_item_id' => $labelItem->id,
        'work_order_id' => $workOrder->id,
        'type' => 'adjustment',
        'quantity' => 275,
        'inventory_delta' => -275,
        'reason' => 'cycle_count',
        'reference' => 'COUNT-0312',
    ]);
});

test('users can record cycle count adjustments', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 5000,
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.adjust.store'), [
            'label_item_id' => $labelItem->id,
            'quantity' => 125,
            'direction' => 'decrease',
            'reason' => 'cycle_count',
            'notes' => 'Physical count came up short',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 4875,
    ]);

    $this->assertDatabaseHas('label_inventory_transactions', [
        'label_item_id' => $labelItem->id,
        'type' => 'adjustment',
        'quantity' => 125,
        'inventory_delta' => -125,
        'reason' => 'cycle_count',
        'estimated' => false,
    ]);
});

test('users can record positive manual corrections', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 2200,
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('labels.adjust.store'), [
            'label_item_id' => $labelItem->id,
            'quantity' => 300,
            'direction' => 'increase',
            'reason' => 'correction',
            'reference' => 'COUNT-REVIEW',
        ]);

    $response->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_items', [
        'id' => $labelItem->id,
        'current_quantity' => 2500,
    ]);
});

test('labels page shows low stock alerts based on thresholds', function () {
    $user = User::factory()->create();

    $lowStockItem = LabelItem::factory()->create([
        'sku' => 'LBL-LOW-1',
        'name' => 'A Low Stock Label',
        'current_quantity' => 400,
        'low_stock_threshold' => 500,
    ]);

    LabelItem::factory()->create([
        'sku' => 'LBL-OK-1',
        'name' => 'Z Healthy Label',
        'current_quantity' => 1400,
        'low_stock_threshold' => 500,
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('labels.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Labels/Index')
            ->where('summary.lowStockSkus', 1)
            ->where('labelItems.0.id', $lowStockItem->id)
            ->where('labelItems.0.is_low_stock', true)
            ->where('labelItems.0.low_stock_threshold', 500)
        );
});

test('admins can view label cost totals on the inventory screen', function () {
    Role::findOrCreate('admin');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 1000,
        'cost_per_label' => '0.0550',
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('labels.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Labels/Index')
            ->where('summary.totalCostOnHand', 55)
            ->where('labelItems.0.id', $labelItem->id)
            ->where('labelItems.0.cost_per_label', 0.055)
            ->where('labelItems.0.total_cost_on_hand', 55)
        );
});

test('non admins do not receive label cost data on the inventory screen', function () {
    $user = User::factory()->create();

    LabelItem::factory()->create([
        'current_quantity' => 1000,
        'cost_per_label' => '0.0550',
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('labels.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Labels/Index')
            ->where('auth.can.viewLabelCosts', false)
            ->where('summary.totalCostOnHand', null)
            ->where('labelItems.0.cost_per_label', null)
            ->where('labelItems.0.total_cost_on_hand', null)
        );
});

test('users can close and reopen work orders', function () {
    $user = User::factory()->create();
    $workOrder = LabelWorkOrder::query()->create([
        'number' => 'WO-4100',
        'name' => 'Close and Reopen Flow',
        'status' => 'open',
    ]);

    $this
        ->actingAs($user)
        ->from(route('labels.index'))
        ->patch(route('labels.work-orders.close', $workOrder))
        ->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_work_orders', [
        'id' => $workOrder->id,
        'status' => 'closed',
    ]);

    $this
        ->actingAs($user)
        ->from(route('labels.index'))
        ->patch(route('labels.work-orders.reopen', $workOrder))
        ->assertRedirect(route('labels.index'));

    $this->assertDatabaseHas('label_work_orders', [
        'id' => $workOrder->id,
        'status' => 'open',
    ]);
});

test('users can view production history for a work order', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create();
    $workOrder = LabelWorkOrder::query()->create([
        'number' => 'WO-5100',
        'name' => 'History View',
        'status' => 'open',
    ]);

    $this
        ->actingAs($user)
        ->post(route('labels.checkout.store'), [
            'label_item_id' => $labelItem->id,
            'work_order_id' => $workOrder->id,
            'quantity' => 100,
        ]);

    $response = $this
        ->actingAs($user)
        ->get(route('labels.work-orders.show', $workOrder));

    $response
        ->assertOk()
        ->assertSee('WO-5100')
        ->assertSee('History View');
});

test('closed work orders can not be used for new checkouts', function () {
    $user = User::factory()->create();
    $labelItem = LabelItem::factory()->create([
        'current_quantity' => 1000,
    ]);
    $workOrder = LabelWorkOrder::query()->create([
        'number' => 'WO-6100',
        'name' => 'Closed Run',
        'status' => 'closed',
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('labels.index'))
        ->post(route('labels.checkout.store'), [
            'label_item_id' => $labelItem->id,
            'work_order_id' => $workOrder->id,
            'quantity' => 50,
        ]);

    $response
        ->assertSessionHasErrors('work_order_id')
        ->assertRedirect(route('labels.index'));
});

test('users can view the printable reconciliation report', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('labels.report'));

    $response
        ->assertOk()
        ->assertSee('Label Reconciliation Report');
});

test('admins can view the monthly label cost report', function () {
    Role::findOrCreate('admin');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $response = $this
        ->actingAs($user)
        ->get(route('labels.monthly-report', ['month' => now()->format('Y-m')]));

    $response
        ->assertOk()
        ->assertSee('Monthly Label Cost Report');
});

test('non admins can not view the monthly label cost report', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('labels.monthly-report', ['month' => now()->format('Y-m')]));

    $response->assertForbidden();
});
