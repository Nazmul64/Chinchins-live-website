<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('beauty_categories')) {
            Schema::create('beauty_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 100)->unique();
                $table->string('icon', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('beauty_effects')) {
            Schema::create('beauty_effects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('beauty_categories')->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('slug', 150)->unique();
                $table->string('banuba_effect_id', 255)->nullable();
                $table->string('effect_type', 50)->default('beauty');
                $table->string('sub_category', 50)->nullable();
                $table->string('thumbnail', 255)->nullable();
                $table->string('asset_path', 500)->nullable();
                $table->boolean('is_premium')->default(false);
                $table->boolean('status')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->decimal('min_value', 6, 2)->default(0);
                $table->decimal('max_value', 6, 2)->default(100);
                $table->decimal('default_value', 6, 2)->default(0);
                $table->json('config')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('beauty_presets')) {
            Schema::create('beauty_presets', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('slug', 150)->unique();
                $table->string('thumbnail', 255)->nullable();
                $table->json('settings');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_premium')->default(false);
                $table->boolean('status')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_beauty_settings')) {
            Schema::create('user_beauty_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->json('settings');
                $table->foreignId('selected_preset_id')->nullable()->constrained('beauty_presets')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('beauty_effect_access')) {
            Schema::create('beauty_effect_access', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('effect_id')->constrained('beauty_effects')->cascadeOnDelete();
                $table->string('access_type', 50)->default('FREE');
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'effect_id']);
            });
        }

        if (!Schema::hasTable('beauty_assets')) {
            Schema::create('beauty_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('effect_id')->constrained('beauty_effects')->cascadeOnDelete();
                $table->string('version', 30)->default('1.0.0');
                $table->string('file_path', 500);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('checksum', 128)->nullable();
                $table->string('platform', 30)->default('all');
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        // Seed default categories, effects & presets if empty
        if (DB::table('beauty_categories')->count() === 0) {
            $now = now();
            $catIds = [];
            $categories = [
                ['name' => 'Beauty',      'slug' => 'beauty',      'icon' => 'face_retouching_natural', 'sort_order' => 1],
                ['name' => 'Makeup',      'slug' => 'makeup',      'icon' => 'palette',                 'sort_order' => 2],
                ['name' => 'Filters',     'slug' => 'filters',     'icon' => 'auto_awesome',            'sort_order' => 3],
                ['name' => 'Masks',       'slug' => 'masks',       'icon' => 'masks',                   'sort_order' => 4],
                ['name' => 'Backgrounds', 'slug' => 'backgrounds', 'icon' => 'wallpaper',               'sort_order' => 5],
            ];
            foreach ($categories as $cat) {
                $catIds[$cat['slug']] = DB::table('beauty_categories')->insertGetId(array_merge($cat, [
                    'status' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            $effects = [
                // Beauty -> Face / Eyes / Nose / Lips
                ['beauty', 'Skin Smooth',     'skin-smooth',     'beauty.skin_smooth',  'beauty', 'face', 40, false, 1],
                ['beauty', 'Whitening',       'whitening',       'beauty.whitening',    'beauty', 'face', 20, false, 2],
                ['beauty', 'Rosy',            'rosy',            'beauty.rosy',         'beauty', 'face', 10, false, 3],
                ['beauty', 'Slim',            'face-slim',       'face.slim',           'face',   'face', 0,  false, 4],
                ['beauty', 'Shape',           'face-shape',      'face.shape',          'face',   'face', 0,  false, 5],
                ['beauty', 'Cheekbones',      'cheekbones',      'face.cheekbones',     'face',   'face', 0,  false, 6],
                ['beauty', 'Cheek',           'cheek',           'face.cheek',          'face',   'face', 0,  false, 7],
                ['beauty', 'Jaw',             'jaw',             'face.jaw',            'face',   'face', 0,  false, 8],
                ['beauty', 'Chin',            'chin',            'face.chin',           'face',   'face', 0,  false, 9],
                ['beauty', 'Chin Shape',      'chin-shape',      'face.chin_shape',     'face',   'face', 0,  true,  10],
                ['beauty', 'Sunken Cheeks',   'sunken-cheeks',   'face.sunken_cheeks',  'face',   'face', 0,  true,  11],
                ['beauty', 'Cheeks and Jaw',  'cheeks-and-jaw',  'face.cheeks_jaw',     'face',   'face', 0,  true,  12],
                ['beauty', 'Eye Size',        'eye-size',        'eyes.size',           'face',   'eyes', 0,  false, 13],
                ['beauty', 'Eye Brighten',    'eye-brighten',    'eyes.brighten',       'face',   'eyes', 0,  false, 14],
                ['beauty', 'Nose Slim',       'nose-slim',       'nose.slim',           'face',   'nose', 0,  false, 15],
                ['beauty', 'Lips Plump',      'lips-plump',      'lips.plump',          'face',   'lips', 0,  true,  16],

                // Makeup -> Face / Eyes / Lipstick / Hair
                ['makeup', 'Brows',           'makeup-brows',      'makeup.brows',       'makeup', 'eyes',     0, false, 20],
                ['makeup', 'Eyeshadow',       'makeup-eyeshadow',  'makeup.eyeshadow',   'makeup', 'eyes',     0, false, 21],
                ['makeup', 'Eyeliner',        'makeup-eyeliner',   'makeup.eyeliner',    'makeup', 'eyes',     0, false, 22],
                ['makeup', 'Eyelashes',       'makeup-eyelashes',  'makeup.eyelashes',   'makeup', 'eyes',     0, false, 23],
                ['makeup', 'Eye Color',       'makeup-eye-color',  'makeup.eye_color',   'makeup', 'eyes',     0, true,  24],
                ['makeup', 'Teeth Whitening', 'makeup-whitening',  'makeup.whitening',   'makeup', 'eyes',     0, false, 25],
                ['makeup', 'Flare',           'makeup-flare',      'makeup.flare',       'makeup', 'eyes',     0, true,  26],
                ['makeup', 'Blush',           'makeup-blush',      'makeup.blush',       'makeup', 'face',     0, false, 27],
                ['makeup', 'Lipstick',        'makeup-lipstick',   'makeup.lipstick',    'makeup', 'lipstick', 0, false, 28],
                ['makeup', 'Hair Tint',       'makeup-hair-tint',  'makeup.hair',        'makeup', 'hair',     0, true,  29],

                // Filters -> LUT Texture / Looks / Presets
                ['filters', 'Natural',        'filter-natural',    'filter.natural',     'filter', 'presets',  50, false, 30],
                ['filters', 'Office',         'filter-office',     'filter.office',      'filter', 'presets',  60, false, 31],
                ['filters', 'Flowers',        'filter-flowers',    'filter.flowers',     'filter', 'presets',  60, false, 32],
                ['filters', 'Fall',           'filter-fall',       'filter.fall',        'filter', 'presets',  60, false, 33],
                ['filters', 'Winter',         'filter-winter',     'filter.winter',      'filter', 'presets',  60, false, 34],
                ['filters', 'Black & White',  'filter-bw',         'filter.bw',          'filter', 'presets',  70, false, 35],
                ['filters', 'Sepia',          'filter-sepia',      'filter.sepia',       'filter', 'presets',  65, false, 36],
                ['filters', 'Warm Glow',      'filter-warm',       'filter.warm',        'filter', 'lut',      55, false, 37],
                ['filters', 'Cool Breeze',    'filter-cool',       'filter.cool',        'filter', 'looks',    55, false, 38],

                // Masks / AR
                ['masks', 'Bunny Ears',       'ar-bunny',          'ar.bunny',           'ar', 'masks', 100, false, 40],
                ['masks', 'Cat Face',         'ar-cat',            'ar.cat',             'ar', 'masks', 100, false, 41],
                ['masks', 'Neon Glasses',     'ar-glasses',        'ar.glasses',         'ar', 'masks', 100, false, 42],
                ['masks', 'Royal Crown',      'ar-crown',          'ar.crown',           'ar', 'masks', 100, true,  43],
                ['masks', 'Masquerade',       'ar-masquerade',     'ar.masquerade',      'ar', 'masks', 100, true,  44],
                ['masks', 'Retro Hat',        'ar-hat',            'ar.hat',             'ar', 'masks', 100, true,  45],

                // Backgrounds
                ['backgrounds', 'Blur',         'bg-blur',         'bg.blur',            'background', 'blur',         70, false, 50],
                ['backgrounds', 'Ocean View',   'bg-ocean',        'bg.ocean',           'background', 'real',         100, false, 51],
                ['backgrounds', 'Cozy Room',    'bg-cozy-room',    'bg.cozy_room',       'background', 'real',         100, false, 52],
                ['backgrounds', 'City Skyline', 'bg-city',         'bg.city',            'background', 'cool',         100, true,  53],
                ['backgrounds', 'Neon Studio',  'bg-neon-studio',  'bg.neon_studio',     'background', 'fantasy',      100, true,  54],
            ];

            foreach ($effects as $e) {
                DB::table('beauty_effects')->insert([
                    'category_id'      => $catIds[$e[0]],
                    'name'             => $e[1],
                    'slug'             => $e[2],
                    'banuba_effect_id' => $e[3],
                    'effect_type'      => $e[4],
                    'sub_category'     => $e[5],
                    'default_value'    => $e[6],
                    'min_value'        => 0,
                    'max_value'        => 100,
                    'is_premium'       => $e[7],
                    'status'           => true,
                    'sort_order'       => $e[8],
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }

            $presets = [
                ['Natural Beauty', 'natural-beauty', ['beauty_enabled' => true, 'skin_smooth' => 40, 'whitening' => 20, 'rosy' => 10, 'face_slim' => 0, 'eye_size' => 0, 'camera_filter' => 'natural'], true, false, 1],
                ['Soft Beauty',    'soft-beauty',    ['beauty_enabled' => true, 'skin_smooth' => 65, 'whitening' => 30, 'rosy' => 25, 'face_slim' => 15, 'eye_size' => 10, 'camera_filter' => 'flowers'], false, false, 2],
                ['Glamour',        'glamour',        ['beauty_enabled' => true, 'skin_smooth' => 75, 'whitening' => 40, 'rosy' => 35, 'face_slim' => 25, 'eye_size' => 20, 'camera_filter' => 'warm'], false, true, 3],
                ['Bright Look',    'bright-look',    ['beauty_enabled' => true, 'skin_smooth' => 50, 'whitening' => 45, 'rosy' => 20, 'face_slim' => 10, 'eye_size' => 15, 'camera_filter' => 'cool'], false, false, 4],
                ['Professional',   'professional',   ['beauty_enabled' => true, 'skin_smooth' => 35, 'whitening' => 15, 'rosy' => 10, 'face_slim' => 5, 'eye_size' => 0, 'camera_filter' => 'office'], false, false, 5],
            ];
            foreach ($presets as $p) {
                DB::table('beauty_presets')->insert([
                    'name'       => $p[0],
                    'slug'       => $p[1],
                    'settings'   => json_encode($p[2]),
                    'is_default' => $p[3],
                    'is_premium' => $p[4],
                    'status'     => true,
                    'sort_order' => $p[5],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('beauty_assets');
        Schema::dropIfExists('beauty_effect_access');
        Schema::dropIfExists('user_beauty_settings');
        Schema::dropIfExists('beauty_presets');
        Schema::dropIfExists('beauty_effects');
        Schema::dropIfExists('beauty_categories');
    }
};
