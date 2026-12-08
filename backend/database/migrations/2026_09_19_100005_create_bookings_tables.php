<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->char('reference', 13)->unique(); // MHM-2MGU-JUVX
            $table->foreignId('visitor_id')->constrained()->restrictOnDelete();
            $table->date('visit_date')->index();
            $table->string('status', 20); // confirmed | completed | expired | cancelled
            $table->string('contact_name', 120);
            $table->string('contact_email', 190)->index();
            $table->string('contact_mobile', 20);
            $table->foreignId('country_id')->constrained()->restrictOnDelete();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->string('city_name', 120);
            $table->unsignedInteger('garden_total_inr');
            $table->unsignedInteger('venues_total_inr');
            $table->unsignedInteger('total_inr');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['visitor_id', 'visit_date']);
            $table->index(['status', 'visit_date']);
            $table->index('created_at');
        });

        Schema::create('booking_venues', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->primary(['booking_id', 'venue_id']);
            $table->index(['venue_id', 'booking_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('reference', 40);
            $table->unsignedInteger('amount_inr');
            $table->string('status', 20); // paid | refunded | failed
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'reference']);
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 10); // email | sms
            $table->string('recipient', 190);
            $table->string('status', 20); // queued | sent | failed
            $table->timestamp('sent_at')->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_venues');
        Schema::dropIfExists('bookings');
    }
};
