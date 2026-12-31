<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE expenses MODIFY COLUMN category VARCHAR(50) NOT NULL DEFAULT 'misc'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE expenses MODIFY COLUMN category ENUM('travel','food','misc') NOT NULL DEFAULT 'misc'");
    }
};
