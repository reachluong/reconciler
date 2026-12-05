<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MerchantDirectory extends Model
{
    protected $fillable = ['name', 'description', 'suggested_categories'];
}
