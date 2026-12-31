<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gift_transactions') && Schema::hasColumn('gift_transactions', 'status')) {
            DB::statement("ALTER TABLE `gift_transactions` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'completed'");
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
