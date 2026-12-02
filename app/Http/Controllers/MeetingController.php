<?php

namespace App\Http\Controllers;

use App\Services\MeetingService;
use App\Services\SignalingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeetingController extends Controller
{
    public function index(): View
    {
        return view('meeting');
    }

    public function join(Request $request, string $room, MeetingService $meetings): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'participant_id' => ['nullable', 'uuid'],
        ]);

        return response()->json($meetings->join(
            $room,
            $data['name'],
            $data['participant_id'] ?? null,
        ));
    }

    public function poll(
        Request $request,
        string $room,
        MeetingService $meetings,
        SignalingService $signaling,
    ): JsonResponse {
        $data = $request->validate([
            'participant_id' => ['required', 'uuid'],
            'after' => ['sometimes', 'integer', 'min:0'],
        ]);

        $participant = $meetings->participantForRoom($room, $data['participant_id']);

        return response()->json([
            ...$meetings->refreshPresence($participant),
            'signals' => $signaling->poll($participant, (int) ($data['after'] ?? 0)),
        ]);
    }

    public function signal(Request $request, string $room, MeetingService $meetings, SignalingService $signaling): JsonResponse
    {
        $data = $request->validate([
            'participant_id' => ['required', 'uuid'],
            'recipient_id' => ['required', 'uuid'],
            'type' => ['required', Rule::in(['offer', 'answer', 'candidate'])],
            'payload' => ['required', 'array'],
        ]);

        $participant = $meetings->participantForRoom($room, $data['participant_id']);
        $signal = $signaling->send(
            $participant,
            $data['recipient_id'],
            $data['type'],
            $data['payload'],
        );

        return response()->json(['id' => $signal->id], 201);
    }

    public function leave(Request $request, string $room, MeetingService $meetings): Response
    {
        $data = $request->validate([
            'participant_id' => ['required', 'uuid'],
        ]);

        $meetings->leave($room, $data['participant_id']);

        return response()->noContent();
    }
}
