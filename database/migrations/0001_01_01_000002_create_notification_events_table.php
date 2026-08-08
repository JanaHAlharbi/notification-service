<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_system_id')->constrained('source_systems');
            // The ID the SOURCE system uses for this event (not our own PK).
            // Combined with source_system_id, this is what enforces idempotency.
            $table->string('event_id');
            $table->string('event_type');
            $table->json('recipients');
            $table->json('channels');
            $table->json('payload');
            $table->string('status')->default('received'); // received|fanned_out
            $table->timestamps();

            $table->unique(['source_system_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_events');
    }
};
