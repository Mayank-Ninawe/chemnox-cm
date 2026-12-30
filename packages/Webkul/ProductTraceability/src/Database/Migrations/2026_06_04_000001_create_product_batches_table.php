<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('product_id')->nullable();
            $table->string('gtin', 50)->index();
            $table->string('batch_no', 100);
            $table->string('serial_no', 100)->nullable();
            $table->date('manufacturer_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['gtin', 'batch_no', 'serial_no']);

            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_batches');
    }
};
