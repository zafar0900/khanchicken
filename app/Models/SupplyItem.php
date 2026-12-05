<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SupplyItem extends Model
{
    public const STATUS_PAID = 'paid';

    public const STATUS_PENDING = 'pending';

    public const STATUS_UNPAID = 'unpaid';

    // Same sum as payment(), for sorting and totals in SQL. Needs the supplies table joined
    public const PAYMENT_SQL = 'ROUND(supply_items.weight * (supplies.supply_rate - supply_items.less_amount), 2)';

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'less_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    // Supply rate minus the customer's less, per kg
    public function rate(): float
    {
        return $this->supply->supply_rate - $this->less_amount;
    }

    public function payment(): float
    {
        return round($this->weight * $this->rate(), 2);
    }

    // Total taken off this supply for the customer, weight times their less per kg
    public function lessTotal(): float
    {
        return round($this->weight * $this->less_amount, 2);
    }

    public function remaining(): float
    {
        return max(round($this->payment() - $this->paid_amount, 2), 0);
    }

    public function status(): string
    {
        return match (true) {
            $this->remaining() == 0 => self::STATUS_PAID,
            $this->paid_amount > 0 => self::STATUS_PENDING,
            default => self::STATUS_UNPAID,
        };
    }

    // Saves the new paid total and logs the difference so analytics knows when money came in
    public function setPaid(float $amount): void
    {
        DB::transaction(function () use ($amount) {
            $change = round($amount - (float) $this->paid_amount, 2);

            $this->paid_amount = $amount;
            $this->save();

            if ($change != 0) {
                $payment = new CustomerPayment();
                $payment->customer_id = $this->customer_id;
                $payment->supply_item_id = $this->id;
                $payment->amount = $change;
                $payment->save();
            }
        });
    }

    // Every rupee received, from supply rows and from lump payments
    public static function totalPaid(): float
    {
        return (float) self::sum('paid_amount') + (float) CustomerPayment::whereNull('supply_item_id')->sum('amount');
    }

    public function paymentData(): array
    {
        return [
            'label' => $this->supply->supply_date->format('j M Y').' · '.number_format($this->weight, 2).' kg',
            'payment' => $this->payment(),
            'paid' => (float) $this->paid_amount,
            'mark_paid_url' => route('admin.supply-items.mark-paid', $this),
            'paid_url' => route('admin.supply-items.paid', $this),
        ];
    }

    // What the customer's mobile app gets for one supply
    public function apiData(): array
    {
        return [
            'id' => $this->id,
            'date' => $this->supply->supply_date->toDateString(),
            'weight' => (float) $this->weight,
            'supply_rate' => (float) $this->supply->supply_rate,
            'less' => (float) $this->less_amount,
            'rate' => $this->rate(),
            'less_total' => $this->lessTotal(),
            'payment' => $this->payment(),
            'paid' => (float) $this->paid_amount,
            'remaining' => $this->remaining(),
            'status' => $this->status(),
        ];
    }

    public function editData(): array
    {
        return [
            'id' => $this->id,
            'customer' => $this->customer->user->name,
            'code' => $this->customer->customer_code,
            'weight' => $this->weight,
            'less' => $this->less_amount,
            'update_url' => route('admin.supplies.items.update', [$this->supply_id, $this->id]),
            'delete_url' => route('admin.supplies.items.destroy', [$this->supply_id, $this->id]),
        ];
    }

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
