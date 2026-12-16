<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installation', function (Blueprint $table): void {
            $table->text('footer')->nullable()->change();
            $table->text('footer_en')->nullable();
            $table->string('footer_credit', 16)->default('powered');
            $table->string('footer_credit_en', 16)->default('powered');
        });
    }

    public function down(): void
    {
        Schema::table('installation', function (Blueprint $table): void {
            $table->dropColumn(['footer_en', 'footer_credit', 'footer_credit_en']);
            $table->string('footer')->nullable()->change();
        });
    }
};
