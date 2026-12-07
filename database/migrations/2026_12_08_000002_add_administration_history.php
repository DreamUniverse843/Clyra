<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('action');
            $t->timestamp('created_at');
        });
        Schema::create('score_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('score_id')->constrained();
            $t->foreignId('actor_id')->constrained('users');
            $t->json('previous_dimensions');
            $t->json('dimensions');
            $t->string('reason');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_revisions');
        Schema::dropIfExists('activity_log');
    }
};
