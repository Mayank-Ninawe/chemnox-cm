<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dc_account_groups')) {
            Schema::create('dc_account_groups', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dc_accounts')) {
            Schema::create('dc_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dc_locations')) {
            Schema::create('dc_locations', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dc_bills')) {
            Schema::create('dc_bills', function (Blueprint $table) {
                $table->id();
                $table->string('bill_type', 20)->index(); // receivable | statement
                $table->string('inv_no')->nullable()->index();
                $table->string('account_code')->nullable()->index();
                $table->string('account_name')->nullable();
                $table->date('inv_date')->nullable()->index();
                $table->date('due_date')->nullable();
                $table->decimal('inv_amount', 15, 2)->default(0);
                $table->decimal('outstanding_amount', 15, 2)->default(0);
                $table->string('salesman')->nullable();
                $table->integer('days_overdue')->default(0);
                $table->boolean('is_od_90_plus')->default(false)->index();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['bill_type', 'inv_no', 'account_code', 'inv_date'], 'dc_bills_lookup_idx');
            });
        }

        if (! Schema::hasTable('dc_orders')) {
            Schema::create('dc_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_type', 20)->index(); // sale | purchase
                $table->string('vch_no')->nullable()->index();
                $table->string('account_code')->nullable();
                $table->string('account_name')->nullable();
                $table->date('order_date')->nullable();
                $table->decimal('amount', 15, 2)->default(0);
                $table->json('meta')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dc_orders');
        Schema::dropIfExists('dc_bills');
        Schema::dropIfExists('dc_locations');
        Schema::dropIfExists('dc_accounts');
        Schema::dropIfExists('dc_account_groups');
    }
};
