<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('user_id');
            $table->unsignedInteger('approved_by')->nullable();

            $table->enum('category', [
                'travel',
                'food',
                'misc',
            ])->default('misc');

            $table->decimal('amount', 12, 2);
            $table->text('description')->nullable();
            $table->string('bill_image')->nullable();
            $table->date('expense_date');

            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
            ])->default('pending');

            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('expense_date');

            $table->foreign('user_id')
                ->references('id')
                ->on('admins')
                ->onDelete('cascade');

            $table->foreign('approved_by')
                ->references('id')
                ->on('admins')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
