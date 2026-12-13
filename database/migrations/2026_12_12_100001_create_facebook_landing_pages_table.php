<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Facebook Landing Pages
        Schema::create('facebook_landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('app_name')->default('Chinchins.live');
            $table->string('logo')->nullable();
            $table->string('banner_image')->nullable();
            $table->string('heading');
            $table->string('subheading', 500)->nullable();
            $table->longText('description')->nullable();
            $table->json('features')->nullable();
            $table->json('screenshots')->nullable();
            $table->json('how_it_works')->nullable();
            $table->string('video_url')->nullable();
            $table->string('download_link', 500);
            $table->string('cta_button_text', 100)->default('Download Now');
            $table->string('cta_final_message', 500)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_url', 500)->nullable();
            $table->string('privacy_policy_url', 500)->nullable();
            $table->string('terms_url', 500)->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->json('theme_config')->nullable();
            $table->boolean('enable_lead_form')->default(true);
            $table->string('status', 20)->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Facebook Pixels Configuration
        Schema::create('facebook_pixels', function (Blueprint $table) {
            $table->id();
            $table->string('pixel_name', 150);
            $table->string('pixel_id', 50)->unique();
            $table->text('access_token')->nullable(); // Encrypted at model layer
            $table->boolean('enable_pixel')->default(true);
            $table->boolean('enable_advanced_matching')->default(false);
            $table->boolean('enable_capi')->default(false);
            $table->string('test_event_code', 100)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Landing Page <-> Pixel Pivot
        Schema::create('facebook_landing_page_pixels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')
                ->constrained('facebook_landing_pages')
                ->cascadeOnDelete();
            $table->foreignId('pixel_id')
                ->constrained('facebook_pixels')
                ->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['landing_page_id', 'pixel_id'], 'lp_pixel_unique');
        });

        // 4. Tracking Events Configuration (Per Landing Page)
        Schema::create('facebook_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')
                ->nullable()
                ->constrained('facebook_landing_pages')
                ->cascadeOnDelete();
            $table->string('event_name', 80);
            $table->string('event_type', 20)->default('standard'); // standard | custom
            $table->string('trigger_action', 60)->default('page_load');
            $table->boolean('is_enabled')->default(true);
            $table->boolean('send_browser')->default(true);
            $table->boolean('send_capi')->default(true);
            $table->json('custom_params')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['landing_page_id', 'event_name'], 'lp_event_unique');
        });

        // 5. Campaign Information (Aggregated UTM Campaigns)
        Schema::create('landing_page_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')
                ->nullable()
                ->constrained('facebook_landing_pages')
                ->cascadeOnDelete();
            $table->string('campaign_key', 64)->unique();
            $table->string('utm_source', 150)->nullable()->index();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 200)->nullable()->index();
            $table->string('utm_content', 200)->nullable();
            $table->string('utm_term', 200)->nullable();
            $table->unsignedBigInteger('visits_count')->default(0);
            $table->unsignedBigInteger('unique_visitors_count')->default(0);
            $table->unsignedBigInteger('download_clicks_count')->default(0);
            $table->unsignedBigInteger('leads_count')->default(0);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        // 6. Landing Page Visits
        Schema::create('landing_page_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')
                ->constrained('facebook_landing_pages')
                ->cascadeOnDelete();
            $table->foreignId('campaign_id')
                ->nullable()
                ->constrained('landing_page_campaigns')
                ->nullOnDelete();
            $table->string('visitor_token', 64)->index();
            $table->string('session_id', 120)->nullable()->index();
            $table->string('utm_source', 150)->nullable()->index();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 200)->nullable()->index();
            $table->string('utm_content', 200)->nullable();
            $table->string('utm_term', 200)->nullable();
            $table->string('fbclid', 255)->nullable();
            $table->string('fbp', 255)->nullable();
            $table->string('fbc', 255)->nullable();
            $table->text('landing_page_url');
            $table->text('referrer')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('country', 100)->nullable()->index();
            $table->string('device_type', 30)->default('Desktop')->index();
            $table->string('browser', 60)->nullable()->index();
            $table->string('os', 60)->nullable();
            $table->text('user_agent')->nullable();
            $table->boolean('is_unique')->default(true)->index();
            $table->boolean('cookie_consent')->default(false);
            $table->timestamp('visited_at')->index();
            $table->timestamps();

            $table->index(['landing_page_id', 'visited_at'], 'lp_visits_page_date_idx');
        });

        // 7. Landing Page Event Logs (Browser + CAPI Deduplicated)
        Schema::create('landing_page_event_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')
                ->constrained('facebook_landing_pages')
                ->cascadeOnDelete();
            $table->foreignId('pixel_id')
                ->nullable()
                ->constrained('facebook_pixels')
                ->nullOnDelete();
            $table->foreignId('visit_id')
                ->nullable()
                ->constrained('landing_page_visits')
                ->nullOnDelete();
            $table->foreignId('campaign_id')
                ->nullable()
                ->constrained('landing_page_campaigns')
                ->nullOnDelete();
            $table->string('visitor_token', 64)->nullable()->index();
            $table->string('event_id', 100)->index();
            $table->string('event_name', 80)->index();
            $table->string('event_type', 20)->default('standard');
            $table->string('source', 20)->default('browser'); // browser | server | both
            $table->boolean('browser_fired')->default(false);
            $table->boolean('capi_sent')->default(false);
            $table->boolean('capi_success')->default(false);
            $table->unsignedSmallInteger('capi_status_code')->nullable();
            $table->json('capi_response')->nullable();
            $table->text('event_source_url')->nullable();
            $table->string('action_source', 30)->default('website');
            $table->string('utm_source', 150)->nullable()->index();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 200)->nullable()->index();
            $table->string('utm_content', 200)->nullable();
            $table->string('utm_term', 200)->nullable();
            $table->string('fbclid', 255)->nullable();
            $table->string('device_type', 30)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('browser', 60)->nullable();
            $table->string('client_ip', 45)->nullable();
            $table->text('client_user_agent')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->unique(['landing_page_id', 'pixel_id', 'event_id'], 'lp_pixel_event_dedup_unique');
            $table->index(['landing_page_id', 'event_name', 'occurred_at'], 'lp_event_analytics_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_page_event_logs');
        Schema::dropIfExists('landing_page_visits');
        Schema::dropIfExists('landing_page_campaigns');
        Schema::dropIfExists('facebook_tracking_events');
        Schema::dropIfExists('facebook_landing_page_pixels');
        Schema::dropIfExists('facebook_pixels');
        Schema::dropIfExists('facebook_landing_pages');
    }
};
