<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 80);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('gate_id')->references('id')->on('gates')->nullOnDelete();
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('name', 80);
            $table->string('subtitle', 120);
            $table->text('description');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('entry_rule', 20); // always_open | single | rooms
            $table->boolean('is_included')->default(false);
            $table->boolean('is_bookable')->default(true);
            $table->unsignedInteger('daily_capacity')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('venue_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['venue_id', 'number']);
        });

        Schema::create('venue_highlights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('text', 200);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['venue_id', 'sort_order']);
        });

        Schema::create('user_venue_access', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'venue_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_venue_access');
        Schema::dropIfExists('venue_highlights');
        Schema::dropIfExists('venue_rooms');
        Schema::dropIfExists('venues');
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['gate_id']));
        Schema::dropIfExists('gates');
    }
};
