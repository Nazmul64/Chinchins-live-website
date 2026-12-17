<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_feature_permissions')) {
            Schema::create('user_feature_permissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('feature_key', 64);
                $table->boolean('is_enabled')->default(false);
                $table->unsignedBigInteger('granted_by')->nullable();
                $table->timestamp('granted_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'feature_key'], 'ufp_user_feature_unique');
                $table->index(['feature_key', 'is_enabled'], 'ufp_feature_enabled_idx');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_feature_permissions');
    }
};
