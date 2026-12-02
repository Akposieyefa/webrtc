<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MeetingRoom extends Model
{
    protected $fillable = ['slug'];

    public function participants(): HasMany
    {
        return $this->hasMany(MeetingParticipant::class);
    }
}
