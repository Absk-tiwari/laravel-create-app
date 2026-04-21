<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $guarded=[];

    public function favorites():HasOne
    {
        return $this->hasOne(Favorite::class);
    }
    public function category():BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }
}
