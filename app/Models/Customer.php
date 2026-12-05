<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    public const FIRST_CODE = 100001;

    public const EMAIL_DOMAIN = 'khanchicken.com';

    protected $hidden = [
        'login_password',
    ];

    protected function casts(): array
    {
        return [
            'customer_code' => 'integer',
            'remaining_payment' => 'decimal:2',
            'less_amount' => 'decimal:2',
            'login_password' => 'encrypted',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'customer_code';
    }

    // What the edit and delete modals need to know about this customer
    public function actionData(): array
    {
        return [
            'code' => $this->customer_code,
            'name' => $this->user->name,
            'phone' => $this->phone,
            'remaining' => $this->remaining_payment,
            'less' => $this->less_amount,
            'update_url' => route('admin.customers.update', $this),
            'delete_url' => route('admin.customers.destroy', $this),
        ];
    }

    // Matches customer ID, name, email and phone
    public function scopeSearch(Builder $query, string $search): void
    {
        $like = '%'.addcslashes($search, '%_\\').'%';
        $digits = preg_replace('/\D/', '', $search);

        // Every email ends in @khanchicken.com, so only search the part before the @
        // unless the admin typed an @ themselves
        $emailLike = str_contains($search, '@') ? $like : $like.'@%';

        $query->where(function ($q) use ($like, $emailLike, $digits) {
            $q->where('customer_code', 'like', $like)
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $emailLike));

            // Match phones whether or not the admin types the spaces and dashes
            if ($digits !== '') {
                $q->orWhereRaw("REPLACE(REPLACE(phone, ' ', ''), '-', '') like ?", ['%'.$digits.'%']);
            }
        });
    }

    // Paid adds up money marked on single supplies and payments added against the total
    public function supplyTotals(): array
    {
        $items = $this->supplyItems()->join('supplies', 'supplies.id', '=', 'supply_items.supply_id');

        $weight = (float) (clone $items)->sum('supply_items.weight');
        $payment = (float) (clone $items)->sum(DB::raw(SupplyItem::PAYMENT_SQL));
        $less = (float) (clone $items)->sum(DB::raw('ROUND(supply_items.weight * supply_items.less_amount, 2)'));
        $paid = (float) (clone $items)->sum('supply_items.paid_amount') + (float) $this->payments()->whereNull('supply_item_id')->sum('amount');

        return [
            'weight' => $weight,
            'payment' => $payment,
            'less' => $less,
            'paid' => $paid,
            'remaining' => max(round($payment - $paid, 2), 0),
        ];
    }

    // Adds supply_remaining, the same number supplyTotals() gives, so a list can show and sort by it
    public function scopeWithSupplyRemaining(Builder $query): void
    {
        $owed = '(SELECT COALESCE(SUM('.SupplyItem::PAYMENT_SQL.' - supply_items.paid_amount), 0) FROM supply_items'
            .' JOIN supplies ON supplies.id = supply_items.supply_id WHERE supply_items.customer_id = customers.id)'
            .' - (SELECT COALESCE(SUM(amount), 0) FROM customer_payments'
            .' WHERE customer_payments.customer_id = customers.id AND customer_payments.supply_item_id IS NULL)';

        $query->selectRaw("ROUND(CASE WHEN {$owed} > 0 THEN {$owed} ELSE 0 END, 2) as supply_remaining");
    }

    // Every customer's remaining from supplyTotals() added up, without loading them one by one
    public static function totalRemaining(): float
    {
        $rows = SupplyItem::join('supplies', 'supplies.id', '=', 'supply_items.supply_id')
            ->groupBy('supply_items.customer_id')
            ->selectRaw('supply_items.customer_id, SUM('.SupplyItem::PAYMENT_SQL.') as due, SUM(supply_items.paid_amount) as paid')
            ->get();

        $lumpPayments = CustomerPayment::whereNull('supply_item_id')
            ->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(amount) as amount')
            ->pluck('amount', 'customer_id');

        // Clamped per customer, so one who overpaid doesn't hide what another owes
        $remaining = $rows->sum(fn ($row) => max(round($row->due - $row->paid - ($lumpPayments[$row->customer_id] ?? 0), 2), 0));

        return round($remaining, 2);
    }

    public function supplyItems(): HasMany
    {
        return $this->hasMany(SupplyItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
