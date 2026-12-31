<?php

namespace App\Http\Controllers\Admin;

use App\Events\LiveGiftSent;
use App\Http\Controllers\Controller;
use App\Models\Gift;
use App\Models\GiftTickerEvent;
use App\Models\GiftTickerSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GiftTickerAdminController extends Controller
{
    public function index(): View
    {
        $settings = GiftTickerSetting::current();

        $stats = [
            'total_events'              => GiftTickerEvent::count(),
            'total_gifts_qty'           => (int) GiftTickerEvent::sum('quantity'),
            'total_coins_spent'         => (int) GiftTickerEvent::sum('total_cost'),
            'total_host_income'         => (int) GiftTickerEvent::sum('host_income'),
            'total_platform_commission' => (int) GiftTickerEvent::sum('platform_commission'),
            'active_gifts'              => Gift::where('is_active', true)->count(),
        ];

        $recentEvents = GiftTickerEvent::with(['sender:id,name,avatar', 'receiver:id,name,avatar', 'gift:id,name,icon_url,coins,coin_price'])
            ->latest()
            ->limit(25)
            ->get();

        return view('admin.gift-ticker.index', compact('settings', 'stats', 'recentEvents'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'position'                    => 'required|in:below_header,top_center,custom',
            'background_type'             => 'required|in:video,image,gradient,color',
            'background_value'            => 'nullable|string|max:500',
            'border_color'                => 'nullable|string|max:60',
            'border_width'                => 'required|integer|min:0|max:10',
            'border_radius'               => 'required|integer|min:0|max:60',
            'text_color'                  => 'nullable|string|max:60',
            'username_color'              => 'nullable|string|max:60',
            'gift_name_color'             => 'nullable|string|max:60',
            'banner_height'               => 'required|integer|min:32|max:120',
            'banner_width_percent'        => 'required|integer|min:50|max:100',
            'ticker_avatar_size'          => 'required|integer|min:16|max:48',
            'pk_emblem_width_percent'     => 'required|integer|min:50|max:100',
            'pk_emblem_height'            => 'required|integer|min:120|max:420',
            'pk_avatar_size'              => 'required|integer|min:28|max:96',
            'display_duration_ms'         => 'required|integer|min:1500|max:20000',
            'queue_limit'                 => 'required|integer|min:5|max:100',
            'combo_window_ms'             => 'required|integer|min:1000|max:15000',
            'animation_type'              => 'required|in:slide_left,slide_right,fade,scale',
            'host_income_percent'         => 'required|integer|min:0|max:100',
            'platform_commission_percent' => 'required|integer|min:0|max:100',
            'banner_media'                => 'nullable|file|mimes:webm,mp4,mov,png,jpg,jpeg,webp,gif|max:25600',
            'pk_battle_media'             => 'nullable|file|mimes:webm,mp4,mov,png,jpg,jpeg,webp,gif|max:25600',
            'pk_left_color'               => 'nullable|string|max:40',
            'pk_right_color'              => 'nullable|string|max:40',
        ]);

        $settings = GiftTickerSetting::current();

        $bannerPath = $settings->banner_media_path;
        if ($request->hasFile('banner_media')) {
            $file = $request->file('banner_media');
            $dir = public_path('uploads/gift_ticker');
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
            $filename = 'ticker_banner_' . time() . '_' . Str::random(6) . '.' . $ext;
            $file->move($dir, $filename);
            $bannerPath = 'uploads/gift_ticker/' . $filename;

            // Auto-detect background type from uploaded extension
            if (in_array($ext, ['webm', 'mp4', 'mov'], true)) {
                $validated['background_type'] = 'video';
            } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
                $validated['background_type'] = 'image';
            }
        }

        $pkBattlePath = $settings->pk_battle_media_path;
        if ($request->hasFile('pk_battle_media')) {
            $pkFile = $request->file('pk_battle_media');
            $dir = public_path('uploads/gift_ticker');
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $pkExt = strtolower($pkFile->getClientOriginalExtension() ?: 'webm');
            $pkFilename = 'pk_battle_emblem_' . time() . '_' . Str::random(6) . '.' . $pkExt;
            $pkFile->move($dir, $pkFilename);
            $pkBattlePath = 'uploads/gift_ticker/' . $pkFilename;
        }

        $settings->update([
            'enabled'                     => $request->boolean('enabled'),
            'position'                    => $validated['position'],
            'background_type'             => $validated['background_type'],
            'background_value'            => $validated['background_value'] ?: $settings->background_value,
            'banner_media_path'           => $bannerPath,
            'pk_battle_media_path'        => $pkBattlePath,
            'pk_left_color'               => $validated['pk_left_color'] ?: ($settings->pk_left_color ?: '#E11D48'),
            'pk_right_color'              => $validated['pk_right_color'] ?: ($settings->pk_right_color ?: '#2563EB'),
            'pk_show_emblem'              => $request->boolean('pk_show_emblem'),
            'pk_emblem_width_percent'     => $validated['pk_emblem_width_percent'],
            'pk_emblem_height'            => $validated['pk_emblem_height'],
            'pk_avatar_size'              => $validated['pk_avatar_size'],
            'border_color'                => $validated['border_color'] ?: '#F5C451',
            'border_width'                => $validated['border_width'],
            'border_radius'               => $validated['border_radius'],
            'text_color'                  => $validated['text_color'] ?: '#FFFFFF',
            'username_color'              => $validated['username_color'] ?: '#FFE47A',
            'gift_name_color'             => $validated['gift_name_color'] ?: '#FFFFFF',
            'banner_height'               => $validated['banner_height'],
            'banner_width_percent'        => $validated['banner_width_percent'],
            'ticker_avatar_size'          => $validated['ticker_avatar_size'],
            'display_duration_ms'         => $validated['display_duration_ms'],
            'queue_limit'                 => $validated['queue_limit'],
            'combo_enabled'               => $request->boolean('combo_enabled'),
            'combo_window_ms'             => $validated['combo_window_ms'],
            'animation_type'              => $validated['animation_type'],
            'show_go_button'              => $request->boolean('show_go_button'),
            'host_income_percent'         => $validated['host_income_percent'],
            'platform_commission_percent' => $validated['platform_commission_percent'],
        ]);

        return back()->with('success', 'Live Gift Ticker settings saved! All connected Flutter clients will use the updated configuration.');
    }

    public function broadcastTest(Request $request): RedirectResponse
    {
        $request->validate([
            'room_id'     => 'required|string|max:80',
            'sender_name' => 'required|string|max:80',
            'gift_id'     => 'nullable|integer|exists:gifts,id',
            'quantity'    => 'required|integer|min:1|max:999',
        ]);

        $gift = $request->filled('gift_id')
            ? Gift::find($request->integer('gift_id'))
            : Gift::where('is_active', true)->first();

        $payload = [
            'event_type'       => 'gift_sent',
            'transaction_uuid' => (string) Str::uuid(),
            'room_id'          => (string) $request->input('room_id'),
            'target_room_id'   => (string) $request->input('room_id'),
            'sender'           => [
                'id'       => 0,
                'username' => $request->input('sender_name', 'Admin Test'),
                'avatar'   => url('/images/default-avatar.png'),
                'level'    => 9,
            ],
            'receiver'         => [
                'id'       => 0,
                'username' => 'Live Host',
                'avatar'   => url('/images/default-avatar.png'),
            ],
            'gift'             => [
                'id'            => $gift?->id ?? 0,
                'name'          => $gift?->name ?? 'Rose',
                'image'         => $gift?->icon_url ? (str_starts_with($gift->icon_url, 'http') ? $gift->icon_url : url('/' . ltrim($gift->icon_url, '/'))) : null,
                'animation_url' => $gift?->animation_url,
                'price'         => (int) ($gift?->coins ?: $gift?->coin_price ?: 10),
                'quantity'      => $request->integer('quantity', 1),
                'total_cost'    => (int) ($gift?->coins ?: $gift?->coin_price ?: 10) * $request->integer('quantity', 1),
                'combo_count'   => $request->integer('quantity', 1),
                'is_combo'      => $request->integer('quantity', 1) > 1,
            ],
            'created_at'       => now()->toIso8601String(),
        ];

        try {
            broadcast(new LiveGiftSent((string) $request->input('room_id'), $payload));
        } catch (\Throwable $e) {
            return back()->with('error', 'Broadcast failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Test Gift Ticker broadcast sent to Live Room #' . $request->input('room_id') . '!');
    }
}
