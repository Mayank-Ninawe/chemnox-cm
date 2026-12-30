<?php

namespace Webkul\MobileApi\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Webkul\MobileApi\Database\Factories\GtinProductFactory;
use Webkul\Product\Models\Product;

class GtinProduct extends Model
{
    use HasFactory;

    protected static function newFactory(): GtinProductFactory
    {
        return GtinProductFactory::new();
    }

    protected $table = 'gtin_products';

    protected $fillable = [
        'gtin',
        'type',
        'product_id',
        'product_name',
        'brand',
        'description',
        'image_url',
        'price',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'price' => 'float',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
