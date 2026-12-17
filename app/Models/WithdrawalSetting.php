<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WithdrawalSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    /**
     * Default default withdrawal settings configuration.
     */
    public static function defaults(): array
    {
        return [
            'is_withdraw_enabled' => '1',
            'min_withdraw_coins' => '100000',
            'max_withdraw_coins' => '0', // 0 = Unlimited above 100,000 coins
            'commission_percent' => '5.00',
            'seller_commission_percent' => '2.50',
            'rate_coins' => '100', // e.g. 100 Coins = 10 BDT (i.e. 10 Coins = 1 BDT)
            'rate_bdt' => '10.00',
            'rate_per_bdt' => '10.00', // Calculated: rate_coins / rate_bdt
            'notice' => 'Minimum withdrawal is 100,000 Coins (no upper limit). Requests stay Pending until Admin approves, after which coins are deducted and payout is sent manually to your number.',
        ];
    }

    /**
     * Get a setting value by key with optional fallback.
     */
    public static function get(string $key, $default = null)
    {
        $defaults = static::defaults();
        $fallback = $default ?? ($defaults[$key] ?? null);

        $setting = static::where('key', $key)->first();
        if ($setting) {
            return $setting->value ?? $fallback;
        }

        return $fallback;
    }

    /**
     * Set a setting value by key.
     */
    public static function set(string $key, $value, ?string $description = null): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'description' => $description,
            ]
        );
    }

    /**
     * Automatic Redis & In-Memory Cache Invalidation.
     */
    protected static function booted(): void
    {
        $clearCache = function ($ws) {
            \Illuminate\Support\Facades\Cache::forget('withdrawal_settings_all_config');
            \Illuminate\Support\Facades\Cache::forget('api_withdraw_methods_list');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * Get all withdrawal config with Redis / In-Memory caching (< 1ms).
     */
    public static function getAllConfig(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('withdrawal_settings_all_config', 86400, function () {
            $defaults = static::defaults();
            $dbSettings = static::pluck('value', 'key')->toArray();
            $merged = array_merge($defaults, $dbSettings);

            $rateCoins = (int) ($merged['rate_coins'] ?? 100);
            $rateBdt = (float) ($merged['rate_bdt'] ?? 10.00);
            $ratePerBdt = $rateBdt > 0 ? round($rateCoins / $rateBdt, 2) : 10.00;
            $minWithdrawCoins = max(100000, (int) ($merged['min_withdraw_coins'] ?? 100000));
            $maxWithdrawCoins = (int) ($merged['max_withdraw_coins'] ?? 0);
            if ($maxWithdrawCoins > 0 && $maxWithdrawCoins <= $minWithdrawCoins) {
                $maxWithdrawCoins = 0; // Treat legacy 100k cap as Unlimited
            }

            return [
                'is_withdraw_enabled' => (bool) ($merged['is_withdraw_enabled'] ?? '1'),
                'min_withdraw_coins' => $minWithdrawCoins,
                'max_withdraw_coins' => $maxWithdrawCoins,
                'commission_percent' => (float) ($merged['commission_percent'] ?? 5.00),
                'seller_commission_percent' => (float) ($merged['seller_commission_percent'] ?? 2.50),
                'rate_coins' => $rateCoins,
                'rate_bdt' => $rateBdt,
                'rate_per_bdt' => $ratePerBdt,
                'min_withdraw_bdt' => round($minWithdrawCoins / ($ratePerBdt ?: 10), 2),
                'max_withdraw_bdt' => $maxWithdrawCoins > 0 ? round($maxWithdrawCoins / ($ratePerBdt ?: 10), 2) : 0,
                'notice' => $merged['notice'] ?? '',
                'rate_text' => "{$rateCoins} Coins = ৳" . number_format($rateBdt, 2) . " BDT (1 BDT = {$ratePerBdt} Coins)",
            ];
        });
    }
}
