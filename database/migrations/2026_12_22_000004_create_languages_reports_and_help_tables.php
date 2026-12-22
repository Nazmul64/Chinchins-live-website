<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_languages')) {
            Schema::create('app_languages', function (Blueprint $table) {
                $table->id();
                $table->string('title', 80);
                $table->string('localized_title', 80);
                $table->string('code', 16)->unique();
                $table->string('flag_icon', 255)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_default')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            $langs = [
                ['English', 'English', 'EN', true],
                ['Bengali', 'বাংলা', 'BN', false],
                ['Hindi', 'हिन्दी', 'HI', false],
                ['Arabic', 'العربية', 'AR', false],
                ['Turkish', 'Türkçe', 'TR', false],
                ['Spanish', 'Español', 'ES', false],
                ['Portuguese', 'Português', 'PT', false],
                ['German', 'Deutsch', 'DE', false],
                ['Indonesian', 'Bahasa Indonesia', 'ID', false],
                ['Urdu', 'اردو', 'UR', false],
            ];
            foreach ($langs as $i => $l) {
                DB::table('app_languages')->insert([
                    'title'           => $l[0],
                    'localized_title' => $l[1],
                    'code'            => $l[2],
                    'is_active'       => true,
                    'is_default'      => $l[3],
                    'sort_order'      => $i,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }
        }

        if (!Schema::hasTable('report_reasons')) {
            Schema::create('report_reasons', function (Blueprint $table) {
                $table->id();
                $table->string('title', 160);
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            $reasons = [
                'Spam or Scam',
                'Threats or Violence',
                'Impersonation',
                'Abusive Language',
                'Underage User',
                'Sexual Content',
                'Fraud or Fake Offers',
                'Other',
            ];
            foreach ($reasons as $i => $r) {
                DB::table('report_reasons')->insert([
                    'title'      => $r,
                    'is_active'  => true,
                    'sort_order' => $i,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!Schema::hasTable('content_reports')) {
            Schema::create('content_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reporter_id')->index();
                $table->unsignedBigInteger('reported_user_id')->nullable()->index();
                $table->string('report_type', 20)->index(); // short | post | user | comment
                $table->unsignedBigInteger('target_id')->nullable();
                $table->text('target_preview')->nullable();
                $table->unsignedBigInteger('reason_id')->nullable();
                $table->string('reason_text', 255);
                $table->string('status', 20)->default('pending')->index(); // pending | resolved | dismissed
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('help_tickets')) {
            Schema::create('help_tickets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('title', 200);
                $table->text('description');
                $table->string('contact', 150)->nullable();
                $table->string('attachment_url', 255)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | solved
                $table->timestamp('solved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('help_tickets');
        Schema::dropIfExists('content_reports');
        Schema::dropIfExists('report_reasons');
        Schema::dropIfExists('app_languages');
    }
};
