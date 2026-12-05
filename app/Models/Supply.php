<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supply extends Model
{
    protected function casts(): array
    {
        return [
            'supply_date' => 'date',
            'supply_rate' => 'decimal:2',
            'supply_weight' => 'decimal:2',
            'expired_weight' => 'decimal:2',
            'farmer_rate' => 'decimal:2',
        ];
    }

    public function supplyAmount(): float
    {
        return $this->supply_weight * $this->supply_rate;
    }

    public function farmerAmount(): float
    {
        return $this->supply_weight * $this->farmer_rate;
    }

    // What the expired weight would have brought in at the supply rate
    public function expiredAmount(): float
    {
        return round($this->expired_weight * $this->supply_rate, 2);
    }

    // Weight not yet handed out to customers or written off as expired
    public function remainingWeight(): float
    {
        // Lists load the sum with withSum() so each row doesn't run its own query
        $given = array_key_exists('items_sum_weight', $this->attributes)
            ? (float) $this->items_sum_weight
            : (float) $this->items()->sum('weight');

        return round($this->supply_weight - $this->expired_weight - $given, 2);
    }

    // Every kg is either with a customer or marked expired
    public function isComplete(): bool
    {
        return $this->remainingWeight() <= 0;
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplyItem::class)->chaperone();
    }

    // What the edit and delete modals need to know about this supply
    public function actionData(): array
    {
        return [
            'date' => $this->supply_date->format('Y-m-d'),
            'label' => $this->driver_name.' on '.$this->supply_date->format('j M Y'),
            'driver_name' => $this->driver_name,
            'supply_rate' => $this->supply_rate,
            'supply_weight' => $this->supply_weight,
            'farmer_name' => $this->farmer_name,
            'farmer_rate' => $this->farmer_rate,
            'update_url' => route('admin.supplies.update', $this),
            'delete_url' => route('admin.supplies.destroy', $this),
        ];
    }
}
