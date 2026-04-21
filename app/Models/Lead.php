<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\{Model,SoftDeletes};
use Illuminate\Database\Eloquent\Relations\{BelongsTo};

class Lead extends Model
{
    protected $guarded = [];
    use HasFactory;
    use SoftDeletes;

    public function city():BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function state():BelongsTo
    {
        return $this->belongsTo(State::class);
    }
}
