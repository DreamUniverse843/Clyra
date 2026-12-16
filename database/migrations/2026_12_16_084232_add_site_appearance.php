<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installation', function (Blueprint $table): void {
            $table->string('sidebar_mode', 5)->default('dark');
            $table->boolean('fixed_background')->default(false);
            $table->boolean('hide_intro')->default(false);
            foreach (['logo', 'favicon', 'background'] as $image) {
                $table->string($image)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('installation', function (Blueprint $table): void {
            $table->dropColumn(['sidebar_mode', 'fixed_background', 'hide_intro', 'logo', 'favicon', 'background']);
        });
    }
};
