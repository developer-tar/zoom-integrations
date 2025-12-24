<?php

namespace App\Http\Controllers;

use App\Services\ZoomService;
use App\Models\ZoomMeeting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ZoomController extends Controller
{
    protected ZoomService $zoomService;

    public function __construct(ZoomService $zoomService)
    {
        $this->zoomService = $zoomService;
    }

    /**
     * Create a new Zoom meeting
     */
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'topic' => 'required|string|max:200',
            'description' => 'nullable|string',
            'start_time' => 'nullable|date',
            'duration' => 'nullable|integer|min:1|max:240',
            'timezone' => 'nullable|string',
        ]);

        try {
            $meetingData = [
                'topic' => $request->input('topic'),
                'agenda' => $request->input('description'),
                'start_time' => $request->input('start_time'),
                'duration' => $request->input('duration', 60),
                'timezone' => $request->input('timezone', 'UTC'),
            ];

            $userId = Auth::check() ? Auth::id() : null;
            
            $zoomMeeting = $this->zoomService->createMeeting(
                $meetingData,
                $userId
            );

            return response()->json([
                'success' => true,
                'meeting' => $zoomMeeting,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create meeting: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get meeting details
     */
    public function show(string $id): JsonResponse
    {
        try {
            $zoomMeeting = ZoomMeeting::where('zoom_meeting_id', $id)
                ->orWhere('id', $id)
                ->firstOrFail();

            // Optionally fetch latest data from Zoom API
            $meetingData = $this->zoomService->getMeeting($zoomMeeting->zoom_meeting_id);

            return response()->json([
                'success' => true,
                'meeting' => $zoomMeeting,
                'zoom_data' => $meetingData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve meeting: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update a meeting
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'topic' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'start_time' => 'nullable|date',
            'duration' => 'nullable|integer|min:1|max:240',
        ]);

        try {
            $zoomMeeting = ZoomMeeting::where('zoom_meeting_id', $id)
                ->orWhere('id', $id)
                ->firstOrFail();

            $meetingData = [];
            if ($request->has('topic')) {
                $meetingData['topic'] = $request->input('topic');
            }
            if ($request->has('description')) {
                $meetingData['agenda'] = $request->input('description');
            }
            if ($request->has('start_time')) {
                $meetingData['start_time'] = $request->input('start_time');
            }
            if ($request->has('duration')) {
                $meetingData['duration'] = $request->input('duration');
            }

            $this->zoomService->updateMeeting($zoomMeeting->zoom_meeting_id, $meetingData);

            $zoomMeeting->refresh();

            return response()->json([
                'success' => true,
                'meeting' => $zoomMeeting,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update meeting: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a meeting
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $zoomMeeting = ZoomMeeting::where('zoom_meeting_id', $id)
                ->orWhere('id', $id)
                ->firstOrFail();

            $this->zoomService->deleteMeeting($zoomMeeting->zoom_meeting_id);

            return response()->json([
                'success' => true,
                'message' => 'Meeting deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete meeting: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * List all meetings
     */
    public function index(): JsonResponse
    {
        try {
            $meetings = ZoomMeeting::latest()->get();

            return response()->json([
                'success' => true,
                'meetings' => $meetings,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve meetings: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get meeting signature for SDK authentication
     */
    public function getSignature(Request $request): JsonResponse
    {
        $request->validate([
            'meeting_number' => 'required|integer',
            'role' => 'nullable|integer|in:0,1', // 0 = participant, 1 = host
        ]);

        try {
            $signature = $this->zoomService->generateMeetingSignature(
                $request->input('meeting_number'),
                $request->input('role', 0)
            );

            return response()->json([
                'success' => true,
                'signature' => $signature,
                'sdk_key' => config('zoom.client_id'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate signature: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Join meeting page
     */
    public function join(string $id)
    {
        $zoomMeeting = ZoomMeeting::where('zoom_meeting_id', $id)
            ->orWhere('id', $id)
            ->firstOrFail();

        return view('zoom.meeting', [
            'meeting' => $zoomMeeting,
        ]);
    }
}
