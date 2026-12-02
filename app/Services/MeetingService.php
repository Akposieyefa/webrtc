<?php

namespace App\Services;

use App\Models\MeetingParticipant;
use App\Models\MeetingRoom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MeetingService
{
    /**
     * @return array{participant_id: string, is_initiator: bool, peers: array<int, array{id: string, name: string, is_initiator: bool}>}
     */
    public function join(string $roomSlug, string $name, ?string $participantId): array
    {
        $room = MeetingRoom::query()->firstOrCreate(['slug' => $roomSlug]);

        return DB::transaction(function () use ($room, $name, $participantId): array {
            $room = MeetingRoom::query()->whereKey($room->getKey())->lockForUpdate()->firstOrFail();
            $cutoff = now()->subMinutes(2);

            MeetingParticipant::query()
                ->where('meeting_room_id', $room->id)
                ->where('last_seen_at', '<', $cutoff)
                ->delete();

            $participant = $participantId === null
                ? null
                : MeetingParticipant::query()->where('id', $participantId)->first();

            if ($participant !== null && (int) $participant->meeting_room_id !== (int) $room->id) {
                abort(404);
            }

            if ($participant !== null) {
                $participant->update([
                    'name' => $name,
                    'last_seen_at' => now(),
                ]);
                $this->clearSignalsFor($participant);
            } else {
                $activeParticipants = MeetingParticipant::query()
                    ->where('meeting_room_id', $room->id)
                    ->where('last_seen_at', '>=', $cutoff)
                    ->orderBy('joined_order')
                    ->get();

                if ($activeParticipants->count() >= 2) {
                    throw ValidationException::withMessages([
                        'room' => 'This meeting already has two participants.',
                    ]);
                }

                $participant = MeetingParticipant::query()->create([
                    'id' => $participantId ?? (string) Str::uuid(),
                    'meeting_room_id' => $room->id,
                    'name' => $name,
                    'last_seen_at' => now(),
                ]);
            }

            return [
                'participant_id' => $participant->id,
                ...$this->presenceFor($participant),
            ];
        });
    }

    public function participantForRoom(string $roomSlug, string $participantId): MeetingParticipant
    {
        return MeetingParticipant::query()
            ->where('id', $participantId)
            ->whereHas('room', fn ($query) => $query->where('slug', $roomSlug))
            ->firstOrFail();
    }

    /**
     * @return array{is_initiator: bool, peers: array<int, array{id: string, name: string, is_initiator: bool}>}
     */
    public function refreshPresence(MeetingParticipant $participant): array
    {
        $participant->update(['last_seen_at' => now()]);

        return $this->presenceFor($participant->refresh());
    }

    public function leave(string $roomSlug, string $participantId): void
    {
        $participant = MeetingParticipant::query()
            ->where('id', $participantId)
            ->whereHas('room', fn ($query) => $query->where('slug', $roomSlug))
            ->first();

        $participant?->delete();
    }

    /**
     * @return array{is_initiator: bool, peers: array<int, array{id: string, name: string, is_initiator: bool}>}
     */
    private function presenceFor(MeetingParticipant $participant): array
    {
        $activeParticipants = MeetingParticipant::query()
            ->where('meeting_room_id', $participant->meeting_room_id)
            ->where('last_seen_at', '>=', now()->subMinutes(2))
            ->orderBy('joined_order')
            ->get();

        $initiatorId = $activeParticipants->first()?->id;

        return [
            'is_initiator' => $participant->id === $initiatorId,
            'peers' => $activeParticipants
                ->reject(fn (MeetingParticipant $activeParticipant) => $activeParticipant->is($participant))
                ->map(fn (MeetingParticipant $activeParticipant): array => [
                    'id' => $activeParticipant->id,
                    'name' => $activeParticipant->name,
                    'is_initiator' => $activeParticipant->id === $initiatorId,
                ])
                ->values()
                ->all(),
        ];
    }

    private function clearSignalsFor(MeetingParticipant $participant): void
    {
        $participant->sentSignals()->delete();
        $participant->receivedSignals()->delete();
    }
}
