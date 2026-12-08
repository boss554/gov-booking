<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->char('code', 14)->unique();        // MHM7LAFBN4BGP4
            $table->string('short_ref', 20)->unique(); // 2MGU-JUVX-ESM
            $table->unsignedTinyInteger('position');
            $table->string('holder_name', 120)->index();
            $table->string('category', 20);
            $table->string('nationality', 20);
            $table->date('visit_date');
            $table->string('status', 20); // active | partly_used | fully_used | cancelled | expired
            $table->timestamps();
            $table->unique(['booking_id', 'position']);
            $table->index(['visit_date', 'status']);
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->string('category', 20);
            $table->string('nationality', 20);
            $table->unsignedInteger('unit_price_inr');
            $table->timestamps();
            $table->unique(['ticket_id', 'venue_id']);
        });

        Schema::create('ticket_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->string('state', 20)->default('pending'); // pending | inside | completed
            $table->foreignId('current_room_id')->nullable()->constrained('venue_rooms')->nullOnDelete();
            $table->unsignedTinyInteger('rooms_completed')->default(0);
            $table->timestamp('entered_at')->nullable();
            $table->timestamp('exited_at')->nullable();
            $table->timestamps();
            $table->unique(['ticket_id', 'venue_id']);
            $table->index(['venue_id', 'state']);
        });

        Schema::create('ticket_room_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_room_id')->constrained()->restrictOnDelete();
            $table->timestamp('entered_at');
            $table->timestamp('exited_at')->nullable();
            $table->unique(['ticket_id', 'venue_room_id']); // each chamber once
        });

        Schema::create('scan_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->string('raw_code', 40);
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->foreignId('venue_room_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('direction', 10); // entry | exit
            $table->string('result', 10);    // allowed | denied
            $table->string('reason', 30)->nullable();
            $table->string('message', 255);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('gate_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->index();
            $table->index(['ticket_id', 'created_at']);
            $table->index(['venue_id', 'created_at']);
            $table->index(['result', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_events');
        Schema::dropIfExists('ticket_room_visits');
        Schema::dropIfExists('ticket_entitlements');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('tickets');
    }
};
