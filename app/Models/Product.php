<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $table = 'products';

    protected $primaryKey = 'productCode';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return HasMany<OrderDetail, $this>
     */
    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'productCode', 'productCode');
    }
    protected function casts(): array
    {
        return [
            'quantityInStock' => 'integer',
            'buyPrice' => 'decimal:2',
            'MSRP' => 'decimal:2',
        ];
    }
    /**
     * @return BelongsTo<ProductLine, $this>
     */
    public function productLine(): BelongsTo
    {
        return $this->belongsTo(ProductLine::class, 'productLine', 'productLine');
    }
}
