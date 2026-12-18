<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SafetyReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SafetyReportController extends Controller
{
    /**
     * Store a new in-app safety report or user feedback submission.
     *
     * POST /api/reports (auth:sanctum)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_type' => 'required|in:user,live_room,video_call,chat_message,general_feedback',
            'reported_user_id' => 'nullable|exists:users,id',
            'target_id' => 'nullable|integer',
            'reason' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);

        $report = SafetyReport::create([
            'reporter_user_id' => $request->user()->id,
            'reported_user_id' => $validated['reported_user_id'] ?? null,
            'target_type' => $validated['target_type'],
            'target_id' => $validated['target_id'] ?? null,
            'reason' => trim($validated['reason']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you. Your report has been submitted and will be reviewed promptly by our moderation team.',
            'data' => $report,
        ], 201);
    }
}
