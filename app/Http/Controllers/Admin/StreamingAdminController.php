<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StreamingSetting;
use Illuminate\Http\Request;

class StreamingAdminController extends Controller
{
    /**
     * Display Streaming & Engine Settings.
     */
    public function index()
    {
        $setting = StreamingSetting::getSettings();
        return redirect()->route('admin.settings.index', ['tab' => 'streaming']);
    }

    /**
     * Update Streaming Engine Configurations.
     */
    public function update(Request $request)
    {
        $request->validate([
            'active_driver'         => 'required|in:vps_webrtc,agora,webrtc',
            'is_agora_enabled'      => 'nullable|boolean',
            'agora_project_name'    => 'nullable|string|max:150',
            'agora_app_id'          => 'nullable|string|max:200',
            'agora_app_certificate' => 'nullable|string|max:500',
            'agora_temp_token'      => 'nullable|string',
            'agora_manual_channel'  => 'nullable|string|max:150',
            'agora_debug_mode'      => 'nullable|boolean',
            'agora_sdk_logging'     => 'nullable|boolean',
            'agora_log_level'       => 'nullable|string|in:error,warning,info,verbose',
            'reverb_host'           => 'nullable|string|max:150',
            'reverb_port'           => 'nullable|integer',
            'token_expire_seconds'  => 'nullable|integer|min:300|max:604800',
        ]);

        $driver = $request->input('active_driver') === 'webrtc' ? 'vps_webrtc' : $request->input('active_driver');

        $setting = StreamingSetting::first();
        if (!$setting) {
            $setting = new StreamingSetting();
        }

        $setting->active_driver         = $driver;
        // Strict mutual exclusivity: Agora ON => VPS/Reverb OFF; VPS ON => Agora OFF
        $setting->is_agora_enabled      = ($driver === 'agora');
        $rawAppId = trim($request->input('agora_app_id') ?: '');
        if (empty($rawAppId) || str_contains($rawAppId, '@')) {
            // Browser password manager auto-filled admin email address into this input; sanitize to real App ID
            $rawAppId = config('services.agora.app_id', env('AGORA_APP_ID', 'c13c72df342d4a1386da678ba4c95f13'));
        }
        $setting->agora_app_id          = $rawAppId;
        $setting->agora_app_certificate = trim($request->input('agora_app_certificate') ?: '');
        $setting->agora_temp_token      = $request->input('agora_temp_token') ? trim($request->input('agora_temp_token')) : null;
        $setting->agora_manual_channel  = $request->input('agora_manual_channel') ? trim($request->input('agora_manual_channel')) : null;
        $setting->agora_debug_mode      = $request->boolean('agora_debug_mode', false);
        $setting->agora_sdk_logging     = $request->boolean('agora_sdk_logging', true);
        $setting->agora_log_level       = $request->input('agora_log_level', 'info');
        $setting->enable_video_call     = $request->boolean('enable_video_call', true);
        $setting->enable_audio_call     = $request->boolean('enable_audio_call', true);
        $setting->enable_live_stream    = $request->boolean('enable_live_stream', true);
        $setting->reverb_host           = $request->input('reverb_host');
        $setting->reverb_port           = $request->input('reverb_port') ? (int) $request->input('reverb_port') : null;
        $setting->token_expire_seconds  = (int) ($request->input('token_expire_seconds') ?: 3600);
        $setting->save();

        StreamingSetting::clearCache();
        \App\Services\LiveSyncService::bump(['streaming_engine', 'global']);

        $engineName = $driver === 'agora' ? 'Agora Cloud Engine ONLY (VPS/Reverb Disabled)' : 'VPS Hosting ONLY (LiveKit + Laravel Reverb — Agora Disabled)';
        $tokenMode = (!empty($setting->agora_temp_token)) ? ' [Admin Temp-Token Override Active]' : ' [Auto-Dynamic Token Active]';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'        => true,
                'active_driver' => $driver,
                'is_agora'      => $driver === 'agora',
                'badge_text'    => $driver === 'agora' ? 'Active: Agora Cloud RTC/RTM (VPS OFF)' : 'Active: VPS WebRTC + Reverb (Agora OFF)',
                'message'       => "⚡ {$engineName}{$tokenMode} — synced live to Flutter via AJAX!",
            ]);
        }

        return back()->with('success', "Active Video/Audio Calling Engine updated: {$engineName}{$tokenMode}!")
                     ->with('active_tab', 'streaming');
    }
}
