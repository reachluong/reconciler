<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QbData extends Model
{
    protected $table = 'qb_data';

    protected $fillable = [
        'source', 
        'txn_date', 
        'txn_type', 
        'description',
        'category',
        'amount', 
    ];

    protected function casts(): array
    {
        return [
            'txn_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }
}
