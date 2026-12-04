<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
