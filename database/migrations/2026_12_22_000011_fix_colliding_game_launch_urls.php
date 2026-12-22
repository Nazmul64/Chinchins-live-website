<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Route games whose root slug collides with a public/<slug>/ asset folder
        // to their non-colliding /games/... routes so php artisan serve & Nginx never return 404.
        $fixes = [
            'indian-poker'     => '/games/indian-poker',
            'card-games-21'    => '/games/card-games-21',
            'under-and-over-7' => '/games/under-and-over-7',
            'heads-or-tails'   => '/games/heads-or-tails',
            'bonbon-bonanza'   => '/play-bonbon-bonanza',
            'western-slot'     => '/games/western-vault',
            'burning-hot'      => '/games/burning-hot',
            'crystal'          => '/games/crystal',
            'roman-slot'       => '/games/roman-slots',
            'easter-slot'      => '/games/easter-slots',
            'juice-slots'      => '/games/juice-slots',
        ];

        foreach ($fixes as $slug => $url) {
            DB::table('platform_games')
                ->where('slug', $slug)
                ->update(['launch_url' => $url, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        //
    }
};
