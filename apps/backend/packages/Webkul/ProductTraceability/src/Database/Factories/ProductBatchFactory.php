<?php

namespace Webkul\ProductTraceability\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\ProductTraceability\Models\ProductBatch;

class ProductBatchFactory extends Factory
{
    protected $model = ProductBatch::class;

    public function definition(): array
    {
        return [
            'product_id' => null,
            'gtin' => strtoupper($this->faker->bothify('CNX-####')),
            'batch_no' => strtoupper($this->faker->bothify('BATCH-####')),
            'serial_no' => strtoupper($this->faker->bothify('SER-####')),
            'manufacturer_date' => null,
            'expiry_date' => null,
            'metadata' => null,
        ];
    }
}
