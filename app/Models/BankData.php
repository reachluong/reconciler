<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankData extends Model
{
    protected $table = 'bank_data';

    protected $fillable = [
        'account_type', 
        'txn_date', 
        'description',
        'category',
        'amount', 
        'status',
    ];

    protected function casts(): array
    {
        return [
            'txn_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }
}
