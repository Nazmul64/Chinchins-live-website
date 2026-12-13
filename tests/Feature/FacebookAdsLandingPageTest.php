<?php

namespace Tests\Feature;

use App\Models\FacebookLandingPage;
use App\Models\FacebookPixel;
use App\Models\LandingPageCampaign;
use App\Models\LandingPageEventLog;
use App\Models\LandingPageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacebookAdsLandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $normalUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email'     => 'admin@chinchins.live',
            'name'      => 'Super Admin',
            'is_active' => true,
            'status'    => 'active',
        ]);

        $this->normalUser = User::factory()->create([
            'email'     => 'viewer@example.com',
            'name'      => 'Regular User',
            'is_active' => true,
            'status'    => 'active',
        ]);
    }

    public function test_unauthenticated_and_non_admin_users_cannot_access_facebook_content_admin(): void
    {
        $this->get(route('admin.facebook-content.landing-pages.index'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.facebook-content.pixels.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->normalUser)
            ->get(route('admin.facebook-content.landing-pages.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_create_edit_toggle_duplicate_and_delete_landing_page_and_blocks_reserved_slugs(): void
    {
        // Reserved slug blocked
        $this->actingAs($this->admin)
            ->post(route('admin.facebook-content.landing-pages.store'), [
                'title'           => 'Admin Collision',
                'slug'            => 'admin',
                'app_name'        => 'Chinchins.live',
                'heading'         => 'Test Heading',
                'download_link'   => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
                'cta_button_text' => 'Download Now',
                'status'          => 'active',
            ])
            ->assertSessionHasErrors('slug');

        // Valid creation
        $this->actingAs($this->admin)
            ->post(route('admin.facebook-content.landing-pages.store'), [
                'title'           => 'December Boost Campaign',
                'slug'            => 'december-boost',
                'app_name'        => 'Chinchins.live',
                'heading'         => 'Meet New People, Go Live & Make Friends!',
                'subheading'      => 'Watch live streams & video chat free.',
                'description'     => 'Full details about Chinchins Live.',
                'download_link'   => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
                'cta_button_text' => 'Download Now',
                'status'          => 'active',
                'enable_lead_form' => '1',
                'feature_title'   => ['Live Video Streaming', 'One-to-One Video Call'],
                'feature_icon'    => ['fa-solid fa-video', 'fa-solid fa-phone'],
                'feature_description' => ['HD streaming', 'Private calls'],
                'step_title'      => ['Download Chinchins Live', 'Create Your Account'],
                'step_description' => ['Install from Play Store', 'Sign up fast'],
            ])
            ->assertRedirect(route('admin.facebook-content.landing-pages.index'));

        $page = FacebookLandingPage::where('slug', 'december-boost')->firstOrFail();
        $this->assertEquals('active', $page->status);
        $this->assertCount(2, $page->features);

        // Toggle inactive -> public 404
        $this->actingAs($this->admin)
            ->post(route('admin.facebook-content.landing-pages.toggle-status', $page->id))
            ->assertSessionHas('success');

        $this->assertEquals('inactive', $page->fresh()->status);

        // Duplicate page
        $this->actingAs($this->admin)
            ->post(route('admin.facebook-content.landing-pages.duplicate', $page->id))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('facebook_landing_pages', ['slug' => 'december-boost-copy']);

        // Delete page
        $this->actingAs($this->admin)
            ->delete(route('admin.facebook-content.landing-pages.destroy', $page->id))
            ->assertRedirect(route('admin.facebook-content.landing-pages.index'));
        $this->assertSoftDeleted('facebook_landing_pages', ['id' => $page->id]);
    }

    public function test_inactive_page_returns_404_and_no_pixels_does_not_load_fbevents_script(): void
    {
        $inactive = FacebookLandingPage::create([
            'title'           => 'Hidden Campaign',
            'slug'            => 'hidden-campaign',
            'app_name'        => 'Chinchins.live',
            'heading'         => 'Hidden',
            'download_link'   => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
            'cta_button_text' => 'Download Now',
            'status'          => 'inactive',
        ]);

        $this->get('/hidden-campaign')->assertStatus(404)->assertSee('Campaign Page Not Found');

        $active = FacebookLandingPage::create([
            'title'           => 'No Pixel Page',
            'slug'            => 'no-pixel-page',
            'app_name'        => 'Chinchins.live',
            'heading'         => 'Meet New People, Go Live & Make Friends!',
            'download_link'   => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
            'cta_button_text' => 'Download Now',
            'status'          => 'active',
        ]);

        $response = $this->get('/no-pixel-page');
        $response->assertStatus(200);
        $response->assertDontSee('connect.facebook.net/en_US/fbevents.js');
    }

    public function test_active_and_inactive_pixels_initialize_once_and_never_expose_access_token(): void
    {
        $activePixel1 = FacebookPixel::create([
            'pixel_name'   => 'Main Campaign',
            'pixel_id'     => '111122223333444',
            'access_token' => 'EAA_SUPER_SECRET_TOKEN_XYZ_999',
            'enable_pixel' => true,
            'enable_capi'  => false,
            'status'       => 'active',
        ]);

        $activePixel2 = FacebookPixel::create([
            'pixel_name'   => 'Bangladesh Ads',
            'pixel_id'     => '555566667777888',
            'enable_pixel' => true,
            'status'       => 'active',
        ]);

        $inactivePixel = FacebookPixel::create([
            'pixel_name'   => 'Paused Pixel',
            'pixel_id'     => '999900001111222',
            'enable_pixel' => true,
            'status'       => 'inactive',
        ]);

        // Verify token encrypted at rest and masked in UI
        $rawDbToken = \Illuminate\Support\Facades\DB::table('facebook_pixels')
            ->where('id', $activePixel1->id)
            ->value('access_token');
        $this->assertNotEquals('EAA_SUPER_SECRET_TOKEN_XYZ_999', $rawDbToken);

        $this->actingAs($this->admin)
            ->get(route('admin.facebook-content.pixels.index'))
            ->assertStatus(200)
            ->assertDontSee('EAA_SUPER_SECRET_TOKEN_XYZ_999')
            ->assertSee('EAA_S');

        $page = FacebookLandingPage::create([
            'title'           => 'BD Ads Page',
            'slug'            => 'bd-ads',
            'app_name'        => 'Chinchins.live',
            'heading'         => 'Meet New People, Go Live & Make Friends!',
            'download_link'   => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
            'cta_button_text' => 'Download Now',
            'status'          => 'active',
        ]);

        $page->pixels()->sync([$activePixel1->id, $activePixel2->id, $inactivePixel->id]);

        $resp = $this->get('/bd-ads');
        $resp->assertStatus(200);
        $resp->assertSee('connect.facebook.net/en_US/fbevents.js');
        $resp->assertSee('111122223333444');
        $resp->assertSee('555566667777888');
        $resp->assertDontSee('999900001111222'); // Inactive pixel must NEVER render
        $resp->assertDontSee('EAA_SUPER_SECRET_TOKEN_XYZ_999'); // Access token must NEVER appear in HTML
    }

    public function test_utm_tracking_capi_deduplication_and_analytics_ctr_without_double_counting(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        $pixel = FacebookPixel::create([
            'pixel_name'               => 'CAPI Pixel',
            'pixel_id'                 => '222233334444555',
            'access_token'             => 'EAA_TEST_CAPI_TOKEN_12345',
            'enable_pixel'             => true,
            'enable_advanced_matching' => true,
            'enable_capi'              => true,
            'test_event_code'          => 'TEST9876',
            'status'                   => 'active',
        ]);

        $page = FacebookLandingPage::create([
            'title'            => 'Facebook Campaign',
            'slug'             => 'facebook-campaign',
            'app_name'         => 'Chinchins.live',
            'heading'          => 'Meet New People, Go Live & Make Friends!',
            'download_link'    => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
            'cta_button_text'  => 'Download Now',
            'enable_lead_form' => true,
            'status'           => 'active',
        ]);
        $page->pixels()->sync([$pixel->id]);

        // Visit with UTM & fbclid
        $visitResponse = $this->get('/facebook-campaign?utm_source=facebook&utm_medium=paid&utm_campaign=chinchins_december&utm_content=video_ad_01&utm_term=live_stream&fbclid=FbClId12345');
        $visitResponse->assertStatus(200);

        $this->assertDatabaseHas('landing_page_visits', [
            'landing_page_id' => $page->id,
            'utm_source'      => 'facebook',
            'utm_medium'      => 'paid',
            'utm_campaign'    => 'chinchins_december',
            'utm_content'     => 'video_ad_01',
            'utm_term'        => 'live_stream',
            'fbclid'          => 'FbClId12345',
            'is_unique'       => true,
        ]);

        $this->assertDatabaseHas('landing_page_campaigns', [
            'landing_page_id' => $page->id,
            'utm_campaign'    => 'chinchins_december',
            'visits_count'    => 1,
        ]);

        // Verify CAPI PageView was dispatched with test_event_code
        Http::assertSent(function ($request) {
            $data = $request->data();
            return str_contains($request->url(), '222233334444555/events')
                && ($data['test_event_code'] ?? null) === 'TEST9876'
                && ($data['data'][0]['event_name'] ?? null) === 'PageView';
        });

        // Fire DownloadClick with explicit event_id twice -> must deduplicate!
        $dlEventId = 'downloadclick_test_uuid_001';
        $this->postJson('/lp-track/facebook-campaign/event', [
            'event_name' => 'DownloadClick',
            'event_id'   => $dlEventId,
        ])->assertStatus(200)->assertJson(['success' => true, 'event_id' => $dlEventId]);

        $this->postJson('/lp-track/facebook-campaign/event', [
            'event_name' => 'DownloadClick',
            'event_id'   => $dlEventId,
        ])->assertStatus(200);

        $this->assertEquals(1, LandingPageEventLog::where('event_id', $dlEventId)->count());

        // Submit verified Lead & CompleteRegistration
        $this->postJson('/lp-track/facebook-campaign/lead', [
            'action_type' => 'register',
            'name'        => 'Nazmul',
            'contact'     => 'nazmul@example.com',
            'event_id'    => 'reg_test_uuid_002',
        ])->assertStatus(200)->assertJson([
            'success'    => true,
            'event_name' => 'CompleteRegistration',
            'event_id'   => 'reg_test_uuid_002',
        ]);

        // Analytics Dashboard shows 1 total visitor, 1 unique visitor, 1 download click -> 100% CTR
        $analytics = $this->actingAs($this->admin)
            ->get(route('admin.facebook-content.analytics.index'));
        $analytics->assertStatus(200);
        $analytics->assertSee('100.00%');
        $analytics->assertSee('chinchins_december');

        // CSV Export succeeds
        $csv = $this->actingAs($this->admin)
            ->get(route('admin.facebook-content.analytics.export'));
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }

    public function test_admin_views_create_edit_events_and_pixel_crud_render_and_work(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.facebook-content.landing-pages.create'))
            ->assertStatus(200)
            ->assertSee('Create Facebook Ads Landing Page');

        $page = FacebookLandingPage::create([
            'title'           => 'Editable Page',
            'slug'            => 'editable-page',
            'app_name'        => 'Chinchins.live',
            'heading'         => 'Meet New People, Go Live & Make Friends!',
            'download_link'   => 'https://play.google.com/store/apps/details?id=com.chinchins.live',
            'cta_button_text' => 'Download Now',
            'status'          => 'active',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.facebook-content.landing-pages.edit', $page->id))
            ->assertStatus(200)
            ->assertSee('Editable Page');

        $this->actingAs($this->admin)
            ->get(route('admin.facebook-content.events.index', ['landing_page_id' => $page->id]))
            ->assertStatus(200)
            ->assertSee('DownloadClick')
            ->assertSee('CompleteRegistration');

        $this->actingAs($this->admin)
            ->post(route('admin.facebook-content.events.update', $page->id), [
                'events' => [
                    'PageView'      => ['is_enabled' => '1', 'send_browser' => '1', 'send_capi' => '1'],
                    'DownloadClick' => ['is_enabled' => '1', 'send_browser' => '1', 'send_capi' => '1'],
                ],
            ])
            ->assertRedirect(route('admin.facebook-content.events.index', ['landing_page_id' => $page->id]));

        // Pixel store & update
        $this->actingAs($this->admin)
            ->post(route('admin.facebook-content.pixels.store'), [
                'pixel_name'   => 'Test Pixel Store',
                'pixel_id'     => '777788889999000',
                'access_token' => 'SECRET_ABC_123456',
                'enable_pixel' => '1',
                'status'       => 'active',
            ])
            ->assertRedirect(route('admin.facebook-content.pixels.index'));

        $px = FacebookPixel::where('pixel_id', '777788889999000')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.facebook-content.pixels.update', $px->id), [
                'pixel_name'   => 'Test Pixel Updated',
                'pixel_id'     => '777788889999000',
                'enable_pixel' => '1',
                'status'       => 'active',
            ])
            ->assertRedirect(route('admin.facebook-content.pixels.index'));

        $this->assertEquals('SECRET_ABC_123456', $px->fresh()->decrypted_access_token);
    }
}
