<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('host_profile_card_backgrounds')) {
            $extra = [
                ['gifts_received_icon', 'Gifts Received Top-Right 3D Icon', '240×200 px (PNG/WebP)'],
                ['gallery_icon', 'Gallery Top-Right 3D Crown Icon', '240×200 px (PNG/WebP)'],
            ];
            foreach ($extra as [$key, $label, $size]) {
                if (!DB::table('host_profile_card_backgrounds')->where('card_key', $key)->exists()) {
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
    }

    public function down(): void {}
};
