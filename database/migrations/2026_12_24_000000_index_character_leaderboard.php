<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The heroes board sorts every character by wins, deepest floor and best purse.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', fn (Blueprint $t) => $t->index(['wins', 'best_floor', 'best_gold'], 'characters_leaderboard_index'));
    }

    public function down(): void
    {
        Schema::table('characters', fn (Blueprint $t) => $t->dropIndex('characters_leaderboard_index'));
    }
};
