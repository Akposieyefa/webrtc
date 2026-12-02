<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if(!Schema::hasTable('meeting_participants')) {
            Schema::create('meeting_participants', function (Blueprint $table) {
                $table->bigIncrements('joined_order');
                $table->uuid('id')->unique();
                $table->foreignId('meeting_room_id')->constrained()->cascadeOnDelete();
                $table->string('name', 40);
                $table->timestamp('last_seen_at')->index();
                $table->timestamps();
                $table->index(['meeting_room_id', 'joined_order']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meeting_participants');
    }
};
