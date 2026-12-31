<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('proof_image')->nullable()->after('completed_at');
            $table->text('proof_notes')->nullable()->after('proof_image');
            $table->timestamp('proof_submitted_at')->nullable()->after('proof_notes');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['proof_image', 'proof_notes', 'proof_submitted_at']);
        });
    }
};
