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
        if(!Schema::hasTable('meeting_signals')) {
            Schema::create('meeting_signals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_room_id')->constrained()->cascadeOnDelete();
                $table->foreignUuid('sender_id')->references('id')->on('meeting_participants')->cascadeOnDelete();
                $table->foreignUuid('recipient_id')->references('id')->on('meeting_participants')->cascadeOnDelete();
                $table->string('type', 16);
                $table->json('payload');
                $table->timestamps();
                $table->index(['recipient_id', 'id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meeting_signals');
    }
};
