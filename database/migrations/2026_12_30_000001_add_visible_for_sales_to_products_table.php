<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'visible_for_sales')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('visible_for_sales')->default(true)->after('sku');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'visible_for_sales')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('visible_for_sales');
            });
        }
    }
};
