<?php

namespace Database\Seeders;

use App\Models\CoinPackage;
use Illuminate\Database\Seeder;

class CoinPackageSeeder extends Seeder
{
    /**
     * Seed default Chinchins Gems packages into coin_packages table
     * so Admin can view, edit, toggle, or delete them anytime from /admin/coin-packages.
     */
    public function run(): void
    {
        if (CoinPackage::count() > 0) {
            return;
        }

        $defaults = [
            [
                'title'       => 'Starter Pack',
                'coins'       => 7560,
                'bonus_coins' => 0,
                'price'       => 150.00,
                'currency'    => 'BDT',
                'badge'       => '50% OFF',
                'badge_color' => 'orange',
                'is_popular'  => true,
                'is_active'   => true,
                'sort_order'  => 1,
            ],
            [
                'title'       => 'Basic Pack',
                'coins'       => 8100,
                'bonus_coins' => 500,
                'price'       => 300.00,
                'currency'    => 'BDT',
                'badge'       => '17% OFF',
                'badge_color' => 'pink',
                'is_popular'  => false,
                'is_active'   => true,
                'sort_order'  => 2,
            ],
            [
                'title'       => 'Popular Pack',
                'coins'       => 16380,
                'bonus_coins' => 1000,
                'price'       => 600.00,
                'currency'    => 'BDT',
                'badge'       => '17% OFF',
                'badge_color' => 'purple',
                'is_popular'  => false,
                'is_active'   => true,
                'sort_order'  => 3,
            ],
            [
                'title'       => 'Super Pack',
                'coins'       => 32940,
                'bonus_coins' => 3000,
                'price'       => 1200.00,
                'currency'    => 'BDT',
                'badge'       => '30% OFF',
                'badge_color' => 'blue',
                'is_popular'  => false,
                'is_active'   => true,
                'sort_order'  => 4,
            ],
            [
                'title'       => 'Mega Pack',
                'coins'       => 66600,
                'bonus_coins' => 8000,
                'price'       => 2400.00,
                'currency'    => 'BDT',
                'badge'       => '60% OFF',
                'badge_color' => 'purple',
                'is_popular'  => false,
                'is_active'   => true,
                'sort_order'  => 5,
            ],
            [
                'title'       => 'VIP King Pack',
                'coins'       => 167400,
                'bonus_coins' => 25000,
                'price'       => 6100.00,
                'currency'    => 'BDT',
                'badge'       => '80% OFF',
                'badge_color' => 'gold',
                'is_popular'  => true,
                'is_active'   => true,
                'sort_order'  => 6,
            ],
            [
                'title'       => 'King Deal',
                'coins'       => 500000,
                'bonus_coins' => 100000,
                'price'       => 15000.00,
                'currency'    => 'BDT',
                'badge'       => 'KING DEAL',
                'badge_color' => 'gold',
                'is_popular'  => false,
                'is_active'   => true,
                'sort_order'  => 7,
            ],
        ];

        foreach ($defaults as $pkg) {
            CoinPackage::create($pkg);
        }
    }
}
