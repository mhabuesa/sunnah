<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreeShipping extends Model
{
    protected $fillable = ['product_id', 'expire_date'];

    protected $casts = ['expire_date' => 'date'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeValid(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->whereNull('expire_date')
                ->orWhere('expire_date', '>=', today()->toDateString());
        });
    }
}
