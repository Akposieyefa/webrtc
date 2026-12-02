<?php

namespace App\Services;

use App\Models\MeetingParticipant;
use App\Models\MeetingSignal;
use Illuminate\Validation\ValidationException;

class SignalingService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(
        MeetingParticipant $sender,
        string $recipientId,
        string $type,
        array $payload,
    ): MeetingSignal {
        $recipient = MeetingParticipant::query()
            ->where('id', $recipientId)
            ->where('meeting_room_id', $sender->meeting_room_id)
            ->where('last_seen_at', '>=', now()->subMinutes(2))
            ->first();

        if ($recipient === null) {
            throw ValidationException::withMessages([
                'recipient_id' => 'The other participant is no longer in this meeting.',
            ]);
        }

        if (strlen(json_encode($payload, JSON_THROW_ON_ERROR)) > 65536) {
            throw ValidationException::withMessages([
                'payload' => 'The signaling message is too large.',
            ]);
        }

        return MeetingSignal::query()->create([
            'meeting_room_id' => $sender->meeting_room_id,
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'type' => $type,
            'payload' => $payload,
        ]);
    }

    /**
     * @return array<int, array{id: int, sender_id: string, type: string, payload: array<string, mixed>}>
     */
    public function poll(MeetingParticipant $participant, int $after): array
    {
        return MeetingSignal::query()
            ->where('recipient_id', $participant->id)
            ->where('id', '>', $after)
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'sender_id', 'type', 'payload'])
            ->map(fn (MeetingSignal $signal): array => [
                'id' => $signal->id,
                'sender_id' => $signal->sender_id,
                'type' => $signal->type,
                'payload' => $signal->payload,
            ])
            ->all();
    }
}
