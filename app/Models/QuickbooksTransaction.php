<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuickbooksTransaction extends Model
{
    protected $fillable = [
        'source',
        'txn_date',
        'txn_type',
        'description',
        'amount',
        'category',
    ];

    protected function casts(): array
    {
        return [
            'txn_date' => 'date',
            'amount'   => 'decimal:2',
        ];
    }
}
