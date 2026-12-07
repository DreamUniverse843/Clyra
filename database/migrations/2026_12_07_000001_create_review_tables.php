<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('reviewer');
            $table->string('token_hash', 64)->nullable()->unique();
        });
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('required_tasks');
            $table->json('rubric');
            $table->timestamps();
        });
        Schema::create('entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('competition_id')->constrained();
            $table->string('title');
            $table->string('current_code', 40);
            $table->timestamps();
        });
        Schema::create('entry_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('entry_id')->constrained();
            $table->foreignId('competition_id')->constrained();
            $table->string('code', 40);
            $table->timestamps();
            $table->unique(['competition_id', 'code']);
        });
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('entry_id')->constrained();
            $table->string('path')->unique();
            $table->string('sha256', 64);
            $table->string('mime', 100);
            $table->timestamps();
        });
        Schema::create('review_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('entry_id')->constrained();
            $table->unsignedSmallInteger('number');
            $table->timestamps();
            $table->unique(['entry_id', 'number']);
        });
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_task_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('material_id')->constrained();
            $table->string('batch', 40);
            $table->string('entry_code', 40);
            $table->json('rubric');
            $table->string('replacement_reason')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->unique()->constrained();
            $table->json('dimensions');
            $table->unsignedInteger('total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['scores', 'assignments', 'review_tasks', 'materials', 'entry_codes', 'entries', 'competitions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['token_hash']);
            $table->dropColumn(['role', 'token_hash']);
        });
    }
};
