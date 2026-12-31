<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gtin_products', function (Blueprint $table) {
            $table->id();
            $table->string('gtin', 50)->unique();
            $table->string('type')->default('EAN'); // EAN, UPC, QR
            $table->unsignedInteger('product_id')->nullable();
            $table->string('product_name')->nullable();
            $table->string('brand')->nullable();
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('gtin');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gtin_products');
    }
};
