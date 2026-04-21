<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePurchase extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $table = 'sales_and_purchases';

    public function customer():BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
