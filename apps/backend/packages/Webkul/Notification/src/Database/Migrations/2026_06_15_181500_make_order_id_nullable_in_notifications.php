<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE notifications DROP FOREIGN KEY notifications_order_id_foreign');
        DB::statement('ALTER TABLE notifications MODIFY order_id INT UNSIGNED NULL');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_order_id_foreign FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE notifications DROP FOREIGN KEY notifications_order_id_foreign');
        DB::statement('ALTER TABLE notifications MODIFY order_id INT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_order_id_foreign FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE');
    }
};
