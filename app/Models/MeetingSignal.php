<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingSignal extends Model
{
    protected $fillable = ['meeting_room_id', 'sender_id', 'recipient_id', 'type', 'payload'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MeetingRoom::class, 'meeting_room_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(MeetingParticipant::class, 'sender_id', 'id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(MeetingParticipant::class, 'recipient_id', 'id');
    }
}
