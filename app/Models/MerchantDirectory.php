<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MerchantDirectory extends Model
{
    protected $table = 'merchant_directory';

    protected $fillable = ['merchant_name', 'merchant_description', 'suggested_categories'];
}
