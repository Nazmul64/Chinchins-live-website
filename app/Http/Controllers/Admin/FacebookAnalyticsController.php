<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacebookLandingPage;
use App\Models\FacebookPixel;
use App\Models\LandingPageEventLog;
use App\Models\LandingPageVisit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacebookAnalyticsController extends Controller
{
    /**
     * Analytics & Reports Dashboard (SRS Section 9).
     */
    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);

        $landingPages = FacebookLandingPage::orderBy('title')->get();
        $pixels       = FacebookPixel::orderBy('pixel_name')->get();
        $campaignsList = LandingPageVisit::whereNotNull('utm_campaign')
            ->where('utm_campaign', '!=', '')
            ->distinct()
            ->orderBy('utm_campaign')
            ->pluck('utm_campaign');

        // Base Visit Query
        $visitQuery = $this->buildVisitQuery($filters);
        $totalVisitors  = (clone $visitQuery)->count();
        $uniqueVisitors = (clone $visitQuery)->where('is_unique', true)->count();

        // Base Event Log Query (Deduplicated by event_id!)
        $eventQuery = $this->buildEventQuery($filters);

        $eventCounts = (clone $eventQuery)
            ->select('event_name', DB::raw('COUNT(DISTINCT event_id) as unique_events'))
            ->groupBy('event_name')
            ->pluck('unique_events', 'event_name')
            ->toArray();

        $downloadClicks     = (int) ($eventCounts['DownloadClick'] ?? 0);
        $viewContentCount   = (int) ($eventCounts['ViewContent'] ?? 0);
        $pageViewCount      = (int) ($eventCounts['PageView'] ?? 0);
        $leadCount          = (int) ($eventCounts['Lead'] ?? 0);
        $registrationCount  = (int) ($eventCounts['CompleteRegistration'] ?? 0);
        $contactCount       = (int) ($eventCounts['Contact'] ?? 0);

        // SRS Formula: CTR = (Download Clicks / Unique Visitors) * 100
        $ctr = $uniqueVisitors > 0 ? round(($downloadClicks / $uniqueVisitors) * 100, 2) : 0.0;

        // Separate Laravel Local DB Data vs Meta CAPI Delivery Data (never double-counted!)
        $localDbTotalUniqueEvents = (clone $eventQuery)->distinct('event_id')->count('event_id');
        $browserFiredUniqueEvents = (clone $eventQuery)->where('browser_fired', true)->distinct('event_id')->count('event_id');
        $capiDispatchedCount      = (clone $eventQuery)->where('capi_sent', true)->count();
        $capiSuccessCount         = (clone $eventQuery)->where('capi_sent', true)->where('capi_success', true)->count();
        $capiFailedCount          = (clone $eventQuery)->where('capi_sent', true)->where('capi_success', false)->count();
        $deduplicatedBothCount    = (clone $eventQuery)->where('browser_fired', true)->where('capi_sent', true)->distinct('event_id')->count('event_id');

        // Trend Series (Daily / Weekly / Monthly) computed portably in PHP
        $trendData = $this->buildTrendSeries($filters);

        // Landing Page Wise Report
        $pageReports = $this->buildLandingPageReport($filters);

        // Pixel Wise Report
        $pixelReports = $this->buildPixelReport($filters);

        // Campaign Wise Report
        $campaignReports = $this->buildCampaignReport($filters);

        // Device, Country & Browser Breakdowns
        $deviceBreakdown = (clone $visitQuery)
            ->select('device_type', DB::raw('COUNT(*) as total'))
            ->groupBy('device_type')
            ->orderByDesc('total')
            ->get();

        $countryBreakdown = (clone $visitQuery)
            ->select('country', DB::raw('COUNT(*) as total'))
            ->groupBy('country')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $browserBreakdown = (clone $visitQuery)
            ->select('browser', DB::raw('COUNT(*) as total'))
            ->groupBy('browser')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Recent Event Logs
        $recentEvents = (clone $eventQuery)
            ->with(['landingPage:id,title,slug', 'pixel:id,pixel_name,pixel_id'])
            ->latest('occurred_at')
            ->limit(25)
            ->get();

        return view('admin.facebook-content.analytics.index', compact(
            'filters',
            'landingPages',
            'pixels',
            'campaignsList',
            'totalVisitors',
            'uniqueVisitors',
            'downloadClicks',
            'ctr',
            'pageViewCount',
            'viewContentCount',
            'leadCount',
            'registrationCount',
            'contactCount',
            'localDbTotalUniqueEvents',
            'browserFiredUniqueEvents',
            'capiDispatchedCount',
            'capiSuccessCount',
            'capiFailedCount',
            'deduplicatedBothCount',
            'trendData',
            'pageReports',
            'pixelReports',
            'campaignReports',
            'deviceBreakdown',
            'countryBreakdown',
            'browserBreakdown',
            'recentEvents'
        ));
    }

    /**
     * Export filtered analytics & campaign report as CSV (Excel-compatible UTF-8 BOM).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $campaignReports = $this->buildCampaignReport($filters);
        $pageReports = $this->buildLandingPageReport($filters);

        $filename = 'chinchins-facebook-ads-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($filters, $pageReports, $campaignReports) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel rendering
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, ['Chinchins.live - Facebook Ads Landing Page Analytics Report']);
            fputcsv($out, ['Date Range', $filters['start_date'] . ' to ' . $filters['end_date']]);
            fputcsv($out, []);

            fputcsv($out, ['--- LANDING PAGE WISE REPORT ---']);
            fputcsv($out, ['Page Title', 'Slug', 'Total Visitors', 'Unique Visitors', 'Download Clicks', 'CTR (%)', 'Leads', 'Registrations']);
            foreach ($pageReports as $row) {
                fputcsv($out, [
                    $row['title'],
                    '/' . $row['slug'],
                    $row['total_visitors'],
                    $row['unique_visitors'],
                    $row['download_clicks'],
                    $row['ctr'] . '%',
                    $row['leads'],
                    $row['registrations'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['--- CAMPAIGN WISE REPORT (UTM) ---']);
            fputcsv($out, ['UTM Source', 'UTM Medium', 'UTM Campaign', 'UTM Content', 'Total Visitors', 'Unique Visitors', 'Download Clicks', 'CTR (%)']);
            foreach ($campaignReports as $row) {
                fputcsv($out, [
                    $row->utm_source ?? 'Direct',
                    $row->utm_medium ?? '-',
                    $row->utm_campaign ?? '-',
                    $row->utm_content ?? '-',
                    $row->total_visitors,
                    $row->unique_visitors,
                    $row->download_clicks,
                    $row->ctr . '%',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function extractFilters(Request $request): array
    {
        $startDate = $request->input('start_date') ?: now()->subDays(29)->toDateString();
        $endDate   = $request->input('end_date') ?: now()->toDateString();
        $period    = in_array($request->input('period'), ['daily', 'weekly', 'monthly'], true)
            ? $request->input('period')
            : 'daily';

        return [
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'start_at'        => Carbon::parse($startDate)->startOfDay(),
            'end_at'          => Carbon::parse($endDate)->endOfDay(),
            'landing_page_id' => $request->integer('landing_page_id') ?: null,
            'pixel_id'        => $request->integer('pixel_id') ?: null,
            'utm_campaign'    => $request->filled('utm_campaign') ? trim((string) $request->input('utm_campaign')) : null,
            'period'          => $period,
        ];
    }

    protected function buildVisitQuery(array $filters)
    {
        $q = LandingPageVisit::whereBetween('visited_at', [$filters['start_at'], $filters['end_at']]);

        if ($filters['landing_page_id']) {
            $q->where('landing_page_id', $filters['landing_page_id']);
        }
        if ($filters['utm_campaign']) {
            $q->where('utm_campaign', $filters['utm_campaign']);
        }
        if ($filters['pixel_id']) {
            $pixelId = $filters['pixel_id'];
            $q->whereHas('landingPage.pixels', fn ($pq) => $pq->where('facebook_pixels.id', $pixelId));
        }

        return $q;
    }

    protected function buildEventQuery(array $filters)
    {
        $q = LandingPageEventLog::whereBetween('occurred_at', [$filters['start_at'], $filters['end_at']]);

        if ($filters['landing_page_id']) {
            $q->where('landing_page_id', $filters['landing_page_id']);
        }
        if ($filters['pixel_id']) {
            $q->where('pixel_id', $filters['pixel_id']);
        }
        if ($filters['utm_campaign']) {
            $q->where('utm_campaign', $filters['utm_campaign']);
        }

        return $q;
    }

    protected function buildTrendSeries(array $filters): array
    {
        $format = match ($filters['period']) {
            'monthly' => 'Y-m',
            'weekly'  => 'o-\WW',
            default   => 'Y-m-d',
        };

        $visits = $this->buildVisitQuery($filters)->select('visited_at', 'is_unique')->get();
        $clicks = $this->buildEventQuery($filters)
            ->where('event_name', 'DownloadClick')
            ->select('occurred_at', 'event_id')
            ->get()
            ->unique('event_id');

        $buckets = [];
        foreach ($visits as $v) {
            $key = Carbon::parse($v->visited_at)->format($format);
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['visitors' => 0, 'unique' => 0, 'clicks' => 0];
            }
            $buckets[$key]['visitors']++;
            if ($v->is_unique) {
                $buckets[$key]['unique']++;
            }
        }

        foreach ($clicks as $c) {
            $key = Carbon::parse($c->occurred_at)->format($format);
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['visitors' => 0, 'unique' => 0, 'clicks' => 0];
            }
            $buckets[$key]['clicks']++;
        }

        ksort($buckets);

        return [
            'labels'   => array_keys($buckets),
            'visitors' => array_column($buckets, 'visitors'),
            'unique'   => array_column($buckets, 'unique'),
            'clicks'   => array_column($buckets, 'clicks'),
        ];
    }

    protected function buildLandingPageReport(array $filters): array
    {
        $pages = FacebookLandingPage::when(
            $filters['landing_page_id'],
            fn ($q) => $q->where('id', $filters['landing_page_id'])
        )->orderBy('title')->get();

        $visitStats = $this->buildVisitQuery($filters)
            ->select(
                'landing_page_id',
                DB::raw('COUNT(*) as total_visitors'),
                DB::raw('SUM(CASE WHEN is_unique = 1 THEN 1 ELSE 0 END) as unique_visitors')
            )
            ->groupBy('landing_page_id')
            ->get()
            ->keyBy('landing_page_id');

        $eventStats = $this->buildEventQuery($filters)
            ->select(
                'landing_page_id',
                'event_name',
                DB::raw('COUNT(DISTINCT event_id) as cnt')
            )
            ->groupBy('landing_page_id', 'event_name')
            ->get()
            ->groupBy('landing_page_id');

        $rows = [];
        foreach ($pages as $page) {
            $vs = $visitStats->get($page->id);
            $es = ($eventStats->get($page->id) ?? collect())->pluck('cnt', 'event_name');

            $totalVisitors  = (int) ($vs->total_visitors ?? 0);
            $uniqueVisitors = (int) ($vs->unique_visitors ?? 0);
            $clicks         = (int) ($es->get('DownloadClick') ?? 0);

            $rows[] = [
                'id'              => $page->id,
                'title'           => $page->title,
                'slug'            => $page->slug,
                'status'          => $page->status,
                'total_visitors'  => $totalVisitors,
                'unique_visitors' => $uniqueVisitors,
                'download_clicks' => $clicks,
                'ctr'             => $uniqueVisitors > 0 ? round(($clicks / $uniqueVisitors) * 100, 2) : 0.0,
                'leads'           => (int) ($es->get('Lead') ?? 0),
                'registrations'   => (int) ($es->get('CompleteRegistration') ?? 0),
            ];
        }

        usort($rows, fn ($a, $b) => $b['total_visitors'] <=> $a['total_visitors']);
        return $rows;
    }

    protected function buildPixelReport(array $filters): array
    {
        $pixels = FacebookPixel::when(
            $filters['pixel_id'],
            fn ($q) => $q->where('id', $filters['pixel_id'])
        )->orderBy('pixel_name')->get();

        $rows = [];
        foreach ($pixels as $pixel) {
            $logs = $this->buildEventQuery($filters)->where('pixel_id', $pixel->id);

            $pageViews = (clone $logs)->where('event_name', 'PageView')->distinct('event_id')->count('event_id');
            $clicks    = (clone $logs)->where('event_name', 'DownloadClick')->distinct('event_id')->count('event_id');
            $leads     = (clone $logs)->where('event_name', 'Lead')->distinct('event_id')->count('event_id');
            $capiSent  = (clone $logs)->where('capi_sent', true)->count();
            $capiOk    = (clone $logs)->where('capi_sent', true)->where('capi_success', true)->count();

            $rows[] = [
                'id'         => $pixel->id,
                'pixel_name' => $pixel->pixel_name,
                'pixel_id'   => $pixel->pixel_id,
                'status'     => $pixel->status,
                'page_views' => $pageViews,
                'clicks'     => $clicks,
                'leads'      => $leads,
                'capi_sent'  => $capiSent,
                'capi_ok'    => $capiOk,
            ];
        }

        return $rows;
    }

    protected function buildCampaignReport(array $filters)
    {
        $visitsByCampaign = $this->buildVisitQuery($filters)
            ->select(
                'utm_source',
                'utm_medium',
                'utm_campaign',
                'utm_content',
                DB::raw('COUNT(*) as total_visitors'),
                DB::raw('SUM(CASE WHEN is_unique = 1 THEN 1 ELSE 0 END) as unique_visitors')
            )
            ->groupBy('utm_source', 'utm_medium', 'utm_campaign', 'utm_content')
            ->orderByDesc('total_visitors')
            ->limit(50)
            ->get();

        $clicksByCampaign = $this->buildEventQuery($filters)
            ->where('event_name', 'DownloadClick')
            ->select(
                'utm_source',
                'utm_medium',
                'utm_campaign',
                'utm_content',
                DB::raw('COUNT(DISTINCT event_id) as download_clicks')
            )
            ->groupBy('utm_source', 'utm_medium', 'utm_campaign', 'utm_content')
            ->get()
            ->keyBy(fn ($r) => implode('|', [$r->utm_source ?? '', $r->utm_medium ?? '', $r->utm_campaign ?? '', $r->utm_content ?? '']));

        return $visitsByCampaign->map(function ($row) use ($clicksByCampaign) {
            $key = implode('|', [$row->utm_source ?? '', $row->utm_medium ?? '', $row->utm_campaign ?? '', $row->utm_content ?? '']);
            $clicks = (int) ($clicksByCampaign->get($key)->download_clicks ?? 0);
            $row->download_clicks = $clicks;
            $row->ctr = $row->unique_visitors > 0 ? round(($clicks / $row->unique_visitors) * 100, 2) : 0.0;
            return $row;
        });
    }
}
