<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('code', 10)->unique();
                $table->string('iso3', 10)->nullable();
                $table->string('flag', 20)->default('🌐');
                $table->string('dial_code', 20)->default('+');
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(100);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
