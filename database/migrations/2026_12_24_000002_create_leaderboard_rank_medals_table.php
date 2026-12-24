<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('leaderboard_rank_medals')) {
            Schema::create('leaderboard_rank_medals', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('rank_position')->unique(); // 1..25+
                $table->string('title', 80)->nullable();
                $table->string('image_path', 255);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_rank_medals');
    }
};
