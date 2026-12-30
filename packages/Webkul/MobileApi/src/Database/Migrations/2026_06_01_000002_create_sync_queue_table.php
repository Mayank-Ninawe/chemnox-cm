<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_queue', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('entity_type'); // attendance, visit, expense, payment
            $table->string('action'); // create, update
            $table->json('payload');
            $table->string('device_id')->nullable();
            $table->enum('status', ['pending', 'synced', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->string('client_id')->unique()->nullable(); // UUID from mobile
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('client_id');
            $table->foreign('user_id')->references('id')->on('admins')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_queue');
    }
};
