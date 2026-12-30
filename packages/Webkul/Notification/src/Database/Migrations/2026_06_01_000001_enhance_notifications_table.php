<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('title')->nullable()->after('read');
            $table->text('message')->nullable()->after('title');
            $table->string('link')->nullable()->after('message');
            $table->unsignedInteger('notifiable_id')->nullable()->after('link');
            $table->string('notifiable_type')->nullable()->after('notifiable_id');
            $table->unsignedInteger('sender_id')->nullable()->after('notifiable_type');
            $table->json('additional_data')->nullable()->after('sender_id');

            $table->index('notifiable_id');
            $table->index('notifiable_type');
            $table->index('sender_id');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn([
                'title',
                'message',
                'link',
                'notifiable_id',
                'notifiable_type',
                'sender_id',
                'additional_data',
            ]);
        });
    }
};
