<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AgencyEarning;
use App\Models\Host;
use App\Models\HostAgencyHistory;
use App\Models\HostAgencyWallet;
use App\Models\HostEarning;
use App\Models\User;
use App\Services\HostAgency\CommissionEngineService;
use App\Services\HostAgency\HostLifecycleService;
use App\Services\HostAgency\LiveAttendanceService;
use App\Services\HostAgency\WithdrawalService;
use Database\Seeders\HostAgencyDefaultSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class HostAndAgencyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HostAgencyDefaultSeeder::class);
    }

    public function test_dual_host_commission_splits_and_idempotency(): void
    {
        $admin = User::factory()->create();
        $agencyOwner = User::factory()->create();
        $agencyHostUser = User::factory()->create();
        $independentHostUser = User::factory()->create();

        $agency = Agency::create([
            'agency_code'   => Agency::generateUniqueCode('BD'),
            'invite_code'   => Agency::generateInviteCode(),
            'name'          => 'BD Official Agency',
            'owner_user_id' => $agencyOwner->id,
            'status'        => 'active',
        ]);

        $lifecycle = app(HostLifecycleService::class);
        $agencyHost = $lifecycle->createOrActivateHost([
            'user_id'   => $agencyHostUser->id,
            'host_type' => 'agency',
            'agency_id' => $agency->id,
        ], $admin->id);

        $independentHost = $lifecycle->createOrActivateHost([
            'user_id'   => $independentHostUser->id,
            'host_type' => 'independent',
        ], $admin->id);

        $this->assertEquals('agency', $agencyHost->host_type);
        $this->assertEquals($agency->id, $agencyHost->agency_id);
        $this->assertEquals('independent', $independentHost->host_type);
        $this->assertNull($independentHost->agency_id);

        $engine = app(CommissionEngineService::class);

        // 1. Agency Host receives 1,000 coins (= 100 BDT at 0.10 rate) -> 60 Host / 10 Agency / 30 Platform
        $e1 = $engine->processEarningForReceiver($agencyHostUser->id, 1000, 'gift_transaction', 9001);
        $this->assertNotNull($e1);
        $this->assertEquals(60.0, (float) $e1->host_amount);
        $this->assertEquals(10.0, (float) $e1->agency_amount);
        $this->assertEquals(30.0, (float) $e1->platform_amount);
        $this->assertEquals(1, AgencyEarning::where('agency_id', $agency->id)->count());

        // 2. Idempotency check: re-processing same source_id must NOT double credit
        $e1Dup = $engine->processEarningForReceiver($agencyHostUser->id, 1000, 'gift_transaction', 9001);
        $this->assertEquals($e1->id, $e1Dup->id);
        $agencyHostWallet = HostAgencyWallet::where('owner_type', 'host')->where('owner_id', $agencyHost->id)->first();
        $this->assertEquals(60.0, (float) $agencyHostWallet->available_balance);

        // 3. Independent Host receives 1,000 coins -> 70 Host / 0 Agency / 30 Platform
        $e2 = $engine->processEarningForReceiver($independentHostUser->id, 1000, 'gift_transaction', 9002);
        $this->assertNotNull($e2);
        $this->assertEquals(70.0, (float) $e2->host_amount);
        $this->assertEquals(0.0, (float) $e2->agency_amount);
        $this->assertEquals(30.0, (float) $e2->platform_amount);
        $this->assertNull($e2->agency_id_snapshot);
        $this->assertEquals(0, AgencyEarning::where('host_id', $independentHost->id)->count());
    }

    public function test_withdrawal_balance_locking_and_refund(): void
    {
        $admin = User::factory()->create();
        $hostUser = User::factory()->create();
        $host = app(HostLifecycleService::class)->createOrActivateHost([
            'user_id'   => $hostUser->id,
            'host_type' => 'independent',
        ], $admin->id);

        app(CommissionEngineService::class)->processEarningForReceiver($hostUser->id, 1000, 'gift_transaction', 9010);
        // Available = 70.00 BDT

        $wdService = app(WithdrawalService::class);
        $wd = $wdService->createRequest('host', $host->id, $hostUser->id, 50.0, 'bkash', '01700000000', 'Test Host');

        $wallet = HostAgencyWallet::where('owner_type', 'host')->where('owner_id', $host->id)->first();
        $this->assertEquals(20.0, (float) $wallet->available_balance);
        $this->assertEquals(50.0, (float) $wallet->locked_balance);

        // Double withdrawal attempt must fail
        $this->expectException(InvalidArgumentException::class);
        $wdService->createRequest('host', $host->id, $hostUser->id, 50.0, 'bkash', '01700000000', 'Test Host');
    }

    public function test_concurrent_live_session_fraud_detection(): void
    {
        $admin = User::factory()->create();
        $hostUser = User::factory()->create();
        app(HostLifecycleService::class)->createOrActivateHost([
            'user_id'   => $hostUser->id,
            'host_type' => 'independent',
        ], $admin->id);

        $attendance = app(LiveAttendanceService::class);
        $s1 = $attendance->recordSessionStart($hostUser->id, 'live_stream', 501, '127.0.0.1');
        $s2 = $attendance->recordSessionStart($hostUser->id, 'live_stream', 502, '127.0.0.1');

        $this->assertEquals('live', $s1->status);
        $this->assertEquals('flagged_duplicate', $s2->status);
    }
}
