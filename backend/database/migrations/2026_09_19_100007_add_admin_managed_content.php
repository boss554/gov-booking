<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Content the super admin manages from the back office: venue look, FAQs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->string('short_name', 40)->after('name')->default('');
            $table->string('icon', 40)->after('description')->default('ticket');
            $table->string('theme', 20)->after('icon')->default('slate');
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 200);
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::table('venues', fn (Blueprint $table) => $table->dropColumn(['short_name', 'icon', 'theme']));
    }
};
