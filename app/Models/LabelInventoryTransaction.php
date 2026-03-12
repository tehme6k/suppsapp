<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabelInventoryTransaction extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'label_item_id',
        'work_order_id',
        'user_id',
        'type',
        'quantity',
        'inventory_delta',
        'roll_count',
        'estimated',
        'cost_per_label_snapshot',
        'reason',
        'reference',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'inventory_delta' => 'integer',
            'roll_count' => 'integer',
            'estimated' => 'boolean',
            'cost_per_label_snapshot' => 'decimal:4',
        ];
    }

    /**
     * Get the label item for the transaction.
     */
    public function labelItem(): BelongsTo
    {
        return $this->belongsTo(LabelItem::class);
    }

    /**
     * Get the work order tied to the transaction.
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(LabelWorkOrder::class, 'work_order_id');
    }

    /**
     * Get the user who recorded the transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determine the transaction cost using the stored cost snapshot.
     */
    public function transactionCost(): ?float
    {
        if ($this->cost_per_label_snapshot === null) {
            return null;
        }

        return round($this->quantity * (float) $this->cost_per_label_snapshot, 2);
    }
}
