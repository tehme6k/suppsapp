<?php

namespace App\Models;

use Database\Factories\LabelItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabelItem extends Model
{
    /** @use HasFactory<LabelItemFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'name',
        'description',
        'current_quantity',
        'low_stock_threshold',
        'cost_per_label',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'cost_per_label' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Determine whether the item is at or below its low-stock threshold.
     */
    public function isLowStock(): bool
    {
        return $this->low_stock_threshold !== null
            && $this->current_quantity <= $this->low_stock_threshold;
    }

    /**
     * Get the inventory transactions for the label item.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(LabelInventoryTransaction::class);
    }

    /**
     * Determine the current on-hand cost for the SKU.
     */
    public function onHandCost(): ?float
    {
        if ($this->cost_per_label === null) {
            return null;
        }

        return round($this->current_quantity * (float) $this->cost_per_label, 2);
    }
}
