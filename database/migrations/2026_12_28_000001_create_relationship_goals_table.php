<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('relationship_goals')) {
            Schema::create('relationship_goals', function (Blueprint $table) {
                $table->id();
                $table->string('icon', 32)->default('❤️');
                $table->string('title', 120);
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('relationship_goals')->insert([
                [
                    'icon' => '🎯',
                    'title' => 'Activity Partner',
                    'description' => 'Want someone to share hobbies, adventures, and fun experiences with.',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'icon' => '🔥',
                    'title' => 'Friends with Benefits',
                    'description' => 'Looking for a discreet connection with chemistry — no strings attached.',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'icon' => '🤝',
                    'title' => 'Friendship First',
                    'description' => 'Want to start with a meaningful friendship and see what happens.',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'icon' => '🧭',
                    'title' => 'Open to Explore',
                    'description' => 'Not sure yet — open to exploring and seeing where things go.',
                    'sort_order' => 4,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'icon' => '💍',
                    'title' => 'Serious Relationship',
                    'description' => 'Looking to build a deep, committed relationship that lasts long-term.',
                    'sort_order' => 5,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'icon' => '🎉',
                    'title' => 'Casual Dating',
                    'description' => 'Open to fun and lighthearted dates without serious expectations.',
                    'sort_order' => 6,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'icon' => '❤️',
                    'title' => 'Life Partner',
                    'description' => 'Searching for someone to grow old with — marriage and beyond.',
                    'sort_order' => 7,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'relationship_goal_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('relationship_goal_id')->nullable()->after('tags');
                $table->index('relationship_goal_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'relationship_goal_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['relationship_goal_id']);
                $table->dropColumn('relationship_goal_id');
            });
        }
        Schema::dropIfExists('relationship_goals');
    }
};
