<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebNotification extends Model
{
    use HasFactory;
    protected $guarded=[];

    public function createdAt():Attribute
    {
        return Attribute::make(
            get: fn($value) => date('d-m-Y H:i:s', strtotime($value)),
        );
    }
}
