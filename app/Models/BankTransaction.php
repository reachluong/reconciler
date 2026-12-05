<?php

namespace App\Models;

use App\Enums\BankAccountType;
use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    protected $fillable = [
        'account_type',
        'txn_date',
        'description',
        'amount',
        'category',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'account_type' => BankAccountType::class,
            'status'       => TransactionStatus::class,
            'txn_date'     => 'date',
            'amount'       => 'decimal:2',
        ];
    }

    public function scopeActionable(Builder $query): Builder
    {
        return $query->whereIn('status', [
            TransactionStatus::Pending,
            TransactionStatus::Approved,
        ]);
    }
}