<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MeetingParticipant extends Model
{
    protected $primaryKey = 'joined_order';

    protected $fillable = ['id', 'meeting_room_id', 'name', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MeetingRoom::class, 'meeting_room_id');
    }

    public function sentSignals(): HasMany
    {
        return $this->hasMany(MeetingSignal::class, 'sender_id', 'id');
    }

    public function receivedSignals(): HasMany
    {
        return $this->hasMany(MeetingSignal::class, 'recipient_id', 'id');
    }
}
