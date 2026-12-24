<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('streaming_settings')) {
            return;
        }

        $payload = [
            'active_driver'         => 'agora',
            'is_agora_enabled'      => true,
            'agora_project_name'    => 'Chinchins Live Default Project',
            'agora_app_id'          => '055d57db64394a149625cd4efbb0ebfc',
            'agora_app_certificate' => '7a967640fbb44e31856e1166ab08dd23',
            'enable_video_call'     => true,
            'enable_audio_call'     => true,
            'enable_live_stream'    => true,
            'token_expire_seconds'  => 86400,
            'updated_at'            => now(),
        ];

        $existing = DB::table('streaming_settings')->first();
        if ($existing) {
            DB::table('streaming_settings')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('streaming_settings')->insert($payload);
        }

        Cache::forget('streaming_settings_cached_v1');
    }

    public function down(): void
    {
        //
    }
};
