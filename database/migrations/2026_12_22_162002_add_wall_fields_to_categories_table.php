<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // "Welke maat rij je?" above the size buttons. Null for categories without sizes.
            $table->string('size_question')->nullable()->after('position');
            // Sizes shown straight away; the rest goes behind "Andere maten". Null shows all.
            $table->json('featured_sizes')->nullable()->after('size_question');
            // "Alle decks bekijken" under the rail.
            $table->string('browse_label')->nullable()->after('featured_sizes');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['size_question', 'featured_sizes', 'browse_label']);
        });
    }
};
