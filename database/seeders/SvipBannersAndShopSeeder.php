<?php

namespace Database\Seeders;

use App\Models\SvipBanner;
use App\Models\SvipShopItem;
use Illuminate\Database\Seeder;

class SvipBannersAndShopSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default SVIP Exclusive Event Banners (Slider)
        if (SvipBanner::count() === 0) {
            $banners = [
                [
                    'title'       => 'SVIP Exclusive Event',
                    'subtitle'    => 'Complete Tasks, Unlock Exclusive Rewards',
                    'button_text' => 'Go Complete',
                    'media_url'   => null,
                    'media_type'  => 'image',
                    'action_url'  => 'svip_points_shop',
                    'sort_order'  => 1,
                    'status'      => true,
                ],
                [
                    'title'       => 'SVIP Points Shop Live',
                    'subtitle'    => 'Redeem Custom Gifts, Props & Boost Cards',
                    'button_text' => 'Redeem Now',
                    'media_url'   => null,
                    'media_type'  => 'image',
                    'action_url'  => 'svip_points_shop',
                    'sort_order'  => 2,
                    'status'      => true,
                ],
            ];
            foreach ($banners as $b) {
                SvipBanner::create($b);
            }
        }

        // 2. Default SVIP Points Shop Items (matching reference screens)
        if (SvipShopItem::count() === 0) {
            $items = [
                [
                    'title'          => 'Custom Named Gift',
                    'subtitle'       => 'Manual service',
                    'category'       => 'gifts',
                    'media_url'      => null,
                    'media_type'     => 'image',
                    'points_cost'    => 35000,
                    'min_svip_level' => 1,
                    'delivery_type'  => 'manual_service',
                    'stock'          => null,
                    'sort_order'     => 1,
                    'status'         => true,
                ],
                [
                    'title'          => 'Customized Premium Prop',
                    'subtitle'       => 'Manual service',
                    'category'       => 'props',
                    'media_url'      => null,
                    'media_type'     => 'image',
                    'points_cost'    => 20000,
                    'min_svip_level' => 1,
                    'delivery_type'  => 'manual_service',
                    'stock'          => null,
                    'sort_order'     => 2,
                    'status'         => true,
                ],
                [
                    'title'          => 'Custom Prop',
                    'subtitle'       => 'Manual service',
                    'category'       => 'props',
                    'media_url'      => null,
                    'media_type'     => 'image',
                    'points_cost'    => 10000,
                    'min_svip_level' => 1,
                    'delivery_type'  => 'manual_service',
                    'stock'          => null,
                    'sort_order'     => 3,
                    'status'         => true,
                ],
                [
                    'title'          => 'Host Boost Card',
                    'subtitle'       => 'Manual service',
                    'category'       => 'privileges',
                    'media_url'      => null,
                    'media_type'     => 'image',
                    'points_cost'    => 10000,
                    'min_svip_level' => 1,
                    'delivery_type'  => 'manual_service',
                    'stock'          => null,
                    'sort_order'     => 4,
                    'status'         => true,
                ],
            ];
            foreach ($items as $item) {
                SvipShopItem::create($item);
            }
        }
    }
}
