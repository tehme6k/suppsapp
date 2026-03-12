<?php

namespace App\Services;

use App\Models\LabelInventoryTransaction;
use App\Models\LabelItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LabelInventoryManager
{
    /**
     * Record newly received labels.
     */
    public function receive(
        int $labelItemId,
        int $quantity,
        ?int $rollCount,
        ?int $workOrderId,
        ?string $reason,
        string $reference,
        string $notes,
        ?User $user,
    ): LabelInventoryTransaction {
        return $this->recordTransaction(
            labelItemId: $labelItemId,
            quantity: $quantity,
            delta: $quantity,
            type: 'receive',
            rollCount: $rollCount,
            workOrderId: $workOrderId,
            reason: $reason,
            reference: $reference,
            notes: $notes,
            estimated: false,
            user: $user,
        );
    }

    /**
     * Record labels checked out to production.
     */
    public function checkout(
        int $labelItemId,
        int $quantity,
        ?int $rollCount,
        ?int $workOrderId,
        ?string $reason,
        string $reference,
        string $notes,
        ?User $user,
    ): LabelInventoryTransaction {
        return $this->recordTransaction(
            labelItemId: $labelItemId,
            quantity: $quantity,
            delta: -$quantity,
            type: 'checkout',
            rollCount: $rollCount,
            workOrderId: $workOrderId,
            reason: $reason,
            reference: $reference,
            notes: $notes,
            estimated: false,
            user: $user,
        );
    }

    /**
     * Record labels returned from production using an estimate.
     */
    public function returnToInventory(
        int $labelItemId,
        int $quantity,
        ?int $rollCount,
        ?int $workOrderId,
        ?string $reason,
        string $reference,
        string $notes,
        ?User $user,
    ): LabelInventoryTransaction {
        return $this->recordTransaction(
            labelItemId: $labelItemId,
            quantity: $quantity,
            delta: $quantity,
            type: 'return',
            rollCount: $rollCount,
            workOrderId: $workOrderId,
            reason: $reason,
            reference: $reference,
            notes: $notes,
            estimated: true,
            user: $user,
        );
    }

    /**
     * Record a manual inventory adjustment or cycle count reconciliation.
     */
    public function adjust(
        int $labelItemId,
        int $quantity,
        int $delta,
        ?int $rollCount,
        ?int $workOrderId,
        string $reason,
        string $reference,
        string $notes,
        ?User $user,
    ): LabelInventoryTransaction {
        return $this->recordTransaction(
            labelItemId: $labelItemId,
            quantity: $quantity,
            delta: $delta,
            type: 'adjustment',
            rollCount: $rollCount,
            workOrderId: $workOrderId,
            reason: $reason,
            reference: $reference,
            notes: $notes,
            estimated: false,
            user: $user,
        );
    }

    /**
     * Record a cycle count using the newly counted on-hand quantity.
     */
    public function cycleCount(
        int $labelItemId,
        int $countedQuantity,
        ?int $rollCount,
        ?int $workOrderId,
        string $reference,
        string $notes,
        ?User $user,
    ): ?LabelInventoryTransaction {
        return DB::transaction(function () use (
            $labelItemId,
            $countedQuantity,
            $rollCount,
            $workOrderId,
            $reference,
            $notes,
            $user,
        ) {
            $labelItem = LabelItem::query()
                ->lockForUpdate()
                ->findOrFail($labelItemId);

            $delta = $countedQuantity - $labelItem->current_quantity;

            if ($delta === 0) {
                return null;
            }

            $labelItem->forceFill([
                'current_quantity' => $countedQuantity,
            ])->save();

            return $this->createTransaction(
                labelItem: $labelItem,
                quantity: abs($delta),
                delta: $delta,
                type: 'adjustment',
                rollCount: $rollCount,
                workOrderId: $workOrderId,
                reason: 'cycle_count',
                reference: $reference,
                notes: $notes,
                estimated: false,
                user: $user,
            );
        });
    }

    /**
     * Record an inventory transaction and update on-hand stock safely.
     */
    private function recordTransaction(
        int $labelItemId,
        int $quantity,
        int $delta,
        string $type,
        ?int $rollCount,
        ?int $workOrderId,
        ?string $reason,
        string $reference,
        string $notes,
        bool $estimated,
        ?User $user,
    ): LabelInventoryTransaction {
        return DB::transaction(function () use (
            $labelItemId,
            $quantity,
            $delta,
            $type,
            $rollCount,
            $workOrderId,
            $reason,
            $reference,
            $notes,
            $estimated,
            $user,
        ) {
            $labelItem = LabelItem::query()
                ->lockForUpdate()
                ->findOrFail($labelItemId);

            $newQuantity = $labelItem->current_quantity + $delta;

            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Not enough labels are available for this checkout.',
                ]);
            }

            $labelItem->forceFill([
                'current_quantity' => $newQuantity,
            ])->save();

            return $this->createTransaction(
                labelItem: $labelItem,
                quantity: $quantity,
                delta: $delta,
                type: $type,
                rollCount: $rollCount,
                workOrderId: $workOrderId,
                reason: $reason,
                reference: $reference,
                notes: $notes,
                estimated: $estimated,
                user: $user,
            );
        });
    }

    /**
     * Persist a transaction row for a label item.
     */
    private function createTransaction(
        LabelItem $labelItem,
        int $quantity,
        int $delta,
        string $type,
        ?int $rollCount,
        ?int $workOrderId,
        ?string $reason,
        string $reference,
        string $notes,
        bool $estimated,
        ?User $user,
    ): LabelInventoryTransaction {
        return $labelItem->transactions()->create([
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $quantity,
            'inventory_delta' => $delta,
            'roll_count' => $rollCount,
            'estimated' => $estimated,
            'cost_per_label_snapshot' => $labelItem->cost_per_label,
            'work_order_id' => $workOrderId,
            'reason' => $reason,
            'reference' => $reference !== '' ? $reference : null,
            'notes' => $notes !== '' ? $notes : null,
        ]);
    }
}
