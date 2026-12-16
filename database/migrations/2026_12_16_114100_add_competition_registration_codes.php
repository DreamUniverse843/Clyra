<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table): void {
            $table->string('registration_mode', 16)->default('both');
            $table->foreignId('manager_id')->nullable()->constrained('users');
        });
        Schema::table('participations', function (Blueprint $table): void {
            $table->foreignId('unit_id')->nullable()->change();
        });
        Schema::create('registration_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('participation_id')->unique()->constrained();
            $table->foreignId('issuer_id')->constrained('users');
            $table->char('digest', 64)->unique();
            $table->text('secret');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_codes');
        Schema::table('competitions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropColumn('registration_mode');
        });
        if (! DB::table('participations')->whereNull('unit_id')->exists()) {
            Schema::table('participations', function (Blueprint $table): void {
                $table->foreignId('unit_id')->nullable(false)->change();
            });
        }
    }
};
