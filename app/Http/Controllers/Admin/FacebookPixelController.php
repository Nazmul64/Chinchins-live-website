<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\FacebookPixel;
use App\Services\MetaPixelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FacebookPixelController extends Controller
{
    public function __construct(
        protected MetaPixelService $metaPixelService
    ) {}

    /**
     * List all Meta Pixels and configuration modal/form.
     */
    public function index()
    {
        $pixels = FacebookPixel::withCount('landingPages')
            ->latest()
            ->get();

        $eventStats = DB::table('landing_page_event_logs')
            ->whereNotNull('pixel_id')
            ->select(
                'pixel_id',
                DB::raw('COUNT(DISTINCT event_id) as total_events'),
                DB::raw("SUM(CASE WHEN capi_sent = 1 AND capi_success = 1 THEN 1 ELSE 0 END) as capi_success_count")
            )
            ->groupBy('pixel_id')
            ->get()
            ->keyBy('pixel_id');

        $stats = [
            'total'       => $pixels->count(),
            'active'      => $pixels->where('status', 'active')->count(),
            'capi_ready'  => $pixels->filter(fn ($p) => $p->canSendCapi())->count(),
            'total_fires' => $eventStats->sum('total_events'),
        ];

        return view('admin.facebook-content.pixels.index', compact('pixels', 'eventStats', 'stats'));
    }

    /**
     * Store a new Meta Pixel.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pixel_name'               => ['required', 'string', 'max:150'],
            'pixel_id'                 => ['required', 'regex:/^[0-9]{8,25}$/', 'unique:facebook_pixels,pixel_id'],
            'access_token'             => ['nullable', 'string', 'max:1000'],
            'test_event_code'          => ['nullable', 'string', 'max:100'],
            'status'                   => ['required', Rule::in(['active', 'inactive'])],
            'notes'                    => ['nullable', 'string', 'max:500'],
        ], [
            'pixel_id.regex' => 'Meta Pixel ID must be numeric (8-25 digits), e.g. 123456789012345.',
        ]);

        $pixel = FacebookPixel::create([
            'pixel_name'               => trim($validated['pixel_name']),
            'pixel_id'                 => trim($validated['pixel_id']),
            'access_token'             => $validated['access_token'] ?? null,
            'enable_pixel'             => $request->boolean('enable_pixel'),
            'enable_advanced_matching' => $request->boolean('enable_advanced_matching'),
            'enable_capi'              => $request->boolean('enable_capi'),
            'test_event_code'          => $validated['test_event_code'] ?? null,
            'status'                   => $validated['status'],
            'notes'                    => $validated['notes'] ?? null,
        ]);

        // Never store access_token in activity logs
        ActivityLog::record(
            'facebook_content',
            'create_pixel',
            "Added Facebook Pixel '{$pixel->pixel_name}' (ID: {$pixel->pixel_id})",
            ['pixel_id' => $pixel->pixel_id, 'status' => $pixel->status]
        );

        return redirect()
            ->route('admin.facebook-content.pixels.index')
            ->with('success', "Pixel '{$pixel->pixel_name}' ({$pixel->pixel_id}) saved successfully!");
    }

    /**
     * Update an existing Meta Pixel.
     */
    public function update(Request $request, FacebookPixel $pixel)
    {
        $validated = $request->validate([
            'pixel_name'      => ['required', 'string', 'max:150'],
            'pixel_id'        => ['required', 'regex:/^[0-9]{8,25}$/', Rule::unique('facebook_pixels', 'pixel_id')->ignore($pixel->id)],
            'access_token'    => ['nullable', 'string', 'max:1000'],
            'test_event_code' => ['nullable', 'string', 'max:100'],
            'status'          => ['required', Rule::in(['active', 'inactive'])],
            'notes'           => ['nullable', 'string', 'max:500'],
        ], [
            'pixel_id.regex' => 'Meta Pixel ID must be numeric (8-25 digits).',
        ]);

        $updateData = [
            'pixel_name'               => trim($validated['pixel_name']),
            'pixel_id'                 => trim($validated['pixel_id']),
            'enable_pixel'             => $request->boolean('enable_pixel'),
            'enable_advanced_matching' => $request->boolean('enable_advanced_matching'),
            'enable_capi'              => $request->boolean('enable_capi'),
            'test_event_code'          => $validated['test_event_code'] ?? null,
            'status'                   => $validated['status'],
            'notes'                    => $validated['notes'] ?? null,
        ];

        // Only overwrite token if user provided a new non-masked token, or explicitly checked clear_token
        if ($request->boolean('clear_access_token')) {
            $updateData['access_token'] = null;
        } elseif ($request->filled('access_token') && !str_contains((string) $request->input('access_token'), '••••')) {
            $updateData['access_token'] = trim((string) $request->input('access_token'));
        }

        $pixel->update($updateData);

        ActivityLog::record(
            'facebook_content',
            'update_pixel',
            "Updated Facebook Pixel '{$pixel->pixel_name}' (ID: {$pixel->pixel_id})",
            ['pixel_id' => $pixel->pixel_id, 'status' => $pixel->status, 'enable_capi' => $pixel->enable_capi]
        );

        return redirect()
            ->route('admin.facebook-content.pixels.index')
            ->with('success', "Pixel '{$pixel->pixel_name}' updated successfully!");
    }

    /**
     * Toggle Pixel Active/Inactive status.
     */
    public function toggleStatus(FacebookPixel $pixel)
    {
        $newStatus = $pixel->status === 'active' ? 'inactive' : 'active';
        $pixel->update(['status' => $newStatus]);

        ActivityLog::record(
            'facebook_content',
            'toggle_pixel',
            "Changed Pixel '{$pixel->pixel_name}' status to {$newStatus}",
            ['pixel_id' => $pixel->pixel_id, 'status' => $newStatus]
        );

        return back()->with('success', "Pixel '{$pixel->pixel_name}' is now " . strtoupper($newStatus) . ".");
    }

    /**
     * Test Meta Conversions API delivery using configured test_event_code.
     */
    public function testCapi(Request $request, FacebookPixel $pixel)
    {
        $result = $this->metaPixelService->sendTestCapiEvent($pixel, $request);

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['message'] . (isset($result['event_id']) ? " (Event ID: {$result['event_id']})" : '')
        );
    }

    /**
     * Delete a Pixel.
     */
    public function destroy(FacebookPixel $pixel)
    {
        $name = $pixel->pixel_name;
        $pixelId = $pixel->pixel_id;
        $pixel->delete();

        ActivityLog::record(
            'facebook_content',
            'delete_pixel',
            "Deleted Facebook Pixel '{$name}' (ID: {$pixelId})",
            ['pixel_id' => $pixelId]
        );

        return back()->with('success', "Pixel '{$name}' deleted.");
    }
}
