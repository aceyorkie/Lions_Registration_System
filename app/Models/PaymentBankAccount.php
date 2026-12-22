<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'bank_name',
    'account_name',
    'account_number',
    'is_active',
    'sort_order',
])]
class PaymentBankAccount extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<PaymentBankAccount>  $query
     * @return Builder<PaymentBankAccount>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array{id: int, bankName: string, accountName: string, accountNumber: string, isActive: bool, sortOrder: int, endpoints: array{update: string, destroy: string}}
     */
    public function toPortalArray(): array
    {
        return [
            'id' => $this->id,
            'bankName' => $this->bank_name,
            'accountName' => $this->account_name,
            'accountNumber' => $this->account_number,
            'isActive' => (bool) $this->is_active,
            'sortOrder' => (int) $this->sort_order,
            'endpoints' => [
                'update' => route('portal.settings.bank-accounts.update', $this),
                'destroy' => route('portal.settings.bank-accounts.destroy', $this),
            ],
        ];
    }
}
