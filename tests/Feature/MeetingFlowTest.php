<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeetingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_participants_can_join_and_the_first_peer_is_the_offer_initiator(): void
    {
        $this->travelTo('2026-12-01 09:00:00');

        $first = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Avery']);
        $second = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Morgan']);

        $first->assertOk()
            ->assertJsonPath('is_initiator', true)
            ->assertJsonPath('peers', []);

        $second->assertOk()
            ->assertJsonPath('is_initiator', false)
            ->assertJsonPath('peers.0.name', 'Avery')
            ->assertJsonPath('peers.0.is_initiator', true);

        $this->assertDatabaseCount('meeting_participants', 2);
    }

    public function test_a_third_active_participant_is_refused_without_creating_a_record(): void
    {
        $this->postJson('/meetings/friday-coffee/join', ['name' => 'Avery'])->assertOk();
        $this->postJson('/meetings/friday-coffee/join', ['name' => 'Morgan'])->assertOk();

        $response = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Jordan']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('room');

        $this->assertDatabaseCount('meeting_participants', 2);
    }

    public function test_signals_are_delivered_to_the_selected_peer_and_not_to_the_sender(): void
    {
        $first = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Avery'])->assertOk();
        $second = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Morgan'])->assertOk();
        $firstId = $first->json('participant_id');
        $secondId = $second->json('participant_id');
        $sdp = "v=0\r\n";

        $this->postJson('/meetings/friday-coffee/signals', [
            'participant_id' => $firstId,
            'recipient_id' => $secondId,
            'type' => 'offer',
            'payload' => ['type' => 'offer', 'sdp' => $sdp],
        ])->assertCreated();

        $this->getJson("/meetings/friday-coffee/poll?participant_id={$secondId}&after=0")
            ->assertOk()
            ->assertJsonPath('signals.0.sender_id', $firstId)
            ->assertJsonPath('signals.0.type', 'offer')
            ->assertJsonPath('signals.0.payload.sdp', $sdp);

        $this->getJson("/meetings/friday-coffee/poll?participant_id={$firstId}&after=0")
            ->assertOk()
            ->assertJsonPath('signals', []);

        $this->assertDatabaseCount('meeting_signals', 1);
    }

    public function test_a_participant_can_refresh_with_the_same_id_and_recover_their_seat(): void
    {
        $first = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Avery'])->assertOk();
        $participantId = $first->json('participant_id');

        $rejoined = $this->postJson('/meetings/friday-coffee/join', [
            'name' => 'Avery',
            'participant_id' => $participantId,
        ]);

        $rejoined->assertOk()
            ->assertJsonPath('participant_id', $participantId)
            ->assertJsonPath('is_initiator', true);

        $this->assertDatabaseCount('meeting_participants', 1);
    }

    public function test_leaving_removes_the_participant_and_releases_a_room_seat(): void
    {
        $first = $this->postJson('/meetings/friday-coffee/join', ['name' => 'Avery'])->assertOk();
        $this->postJson('/meetings/friday-coffee/join', ['name' => 'Morgan'])->assertOk();
        $participantId = $first->json('participant_id');

        $this->deleteJson('/meetings/friday-coffee/leave', [
            'participant_id' => $participantId,
        ])->assertNoContent();

        $this->assertDatabaseMissing('meeting_participants', ['id' => $participantId]);

        $this->postJson('/meetings/friday-coffee/join', ['name' => 'Jordan'])
            ->assertOk()
            ->assertJsonPath('is_initiator', false)
            ->assertJsonPath('peers.0.name', 'Morgan');
    }
}
