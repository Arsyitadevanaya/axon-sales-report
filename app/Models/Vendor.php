<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Vendors are stored as productVendor values in the products table.
 */
class Vendor extends Model
{
    protected $table = 'products';

    protected $primaryKey = 'productVendor';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];
}
