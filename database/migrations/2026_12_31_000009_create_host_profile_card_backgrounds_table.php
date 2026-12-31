<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('host_profile_card_backgrounds')) {
            Schema::create('host_profile_card_backgrounds', function (Blueprint $table) {
                $table->id();
                $table->string('card_key', 60)->unique();
                $table->string('label', 120);
                $table->string('recommended_size', 60)->nullable();
                $table->string('image_path', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $slots = [
                ['charm_level_bg', 'Charm Level Card Background', '540×200 px'],
                ['top_fans_bg', 'Top Fans Card Background', '540×200 px'],
                ['gifts_received_bg', 'Gifts Received Card Background', '1000×420 px'],
                ['gallery_bg', 'Gallery Card Background', '1000×360 px'],
            ];

            foreach ($slots as [$key, $label, $size]) {
                DB::table('host_profile_card_backgrounds')->insert([
                    'card_key'         => $key,
                    'label'            => $label,
                    'recommended_size' => $size,
                    'image_path'       => null,
                    'is_active'        => true,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('host_profile_card_backgrounds');
    }
};
