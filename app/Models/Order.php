<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $with = ['cashier'];
    use HasFactory;
    // use SoftDeletes;
    protected $guarded = [];

    public function customer():BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier():BelongsTo
    {
        return $this->belongsTo(User::class,'cashier_id') ;
    }

    public function session():HasOne
    {
        return $this->hasOne(CashierSession::class);
    }

    public function createdAt():Attribute
    {
        return Attribute::make(
            get:fn($value)=> date('d-m-Y', strtotime($value))
        );
    }
}
