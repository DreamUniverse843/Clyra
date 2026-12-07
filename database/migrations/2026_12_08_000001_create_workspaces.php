<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installation', function (Blueprint $t) {
            $t->id();
            $t->string('name')->default('Clyra');
            $t->string('timezone')->default('Asia/Shanghai');
            $t->timestamp('installed_at')->nullable();
            $t->string('setup_token_hash')->nullable();
        });
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
        });
        Schema::create('participations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('unit_id')->constrained();
            $t->foreignId('competition_id')->constrained();
            $t->string('kind');
            $t->unique(['competition_id', 'unit_id', 'kind']);
        });
        Schema::create('role_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('role');
            $t->foreignId('participation_id')->nullable()->constrained();
            $t->foreignId('parent_id')->nullable()->constrained('role_grants');
            $t->foreignId('granted_by')->nullable()->constrained('users');
            $t->timestamp('created_at');
            $t->timestamp('revoked_at')->nullable();
        });
        foreach (['entries', 'review_tasks'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->foreignId('participation_id')->nullable()->constrained());
        }
        DB::table('installation')->insert(['id' => 1, 'installed_at' => DB::table('users')->where('role', 'admin')->exists() ? now() : null]);
        DB::table('users')->orderBy('id')->each(function ($user) {
            DB::table('role_grants')->insert(['user_id' => $user->id, 'role' => $user->role === 'admin' ? 'ALL' : 'SCORE', 'created_at' => now()]);
        });
    }

    public function down(): void
    {
        foreach (['entries', 'review_tasks'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('participation_id'));
        }
        foreach (['role_grants', 'participations', 'units', 'installation'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
