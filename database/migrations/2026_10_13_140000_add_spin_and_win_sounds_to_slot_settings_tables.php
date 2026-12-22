<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'roman_slots_settings',
            'easter_slots_settings',
            'juice_slots_settings',
            'crystal_settings',
            'burning_hot_settings',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $tableBlueprint) use ($table) {
                    if (!Schema::hasColumn($table, 'spin_sound')) {
                        $tableBlueprint->string('spin_sound')->nullable()->after('bg_music');
                    }
                    if (!Schema::hasColumn($table, 'win_sound')) {
                        $tableBlueprint->string('win_sound')->nullable()->after('spin_sound');
                    }
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'roman_slots_settings',
            'easter_slots_settings',
            'juice_slots_settings',
            'crystal_settings',
            'burning_hot_settings',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $tableBlueprint) use ($table) {
                    if (Schema::hasColumn($table, 'win_sound')) {
                        $tableBlueprint->dropColumn('win_sound');
                    }
                    if (Schema::hasColumn($table, 'spin_sound')) {
                        $tableBlueprint->dropColumn('spin_sound');
                    }
                });
            }
        }
    }
};
