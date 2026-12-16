<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->foreignId('contestant_id')->nullable()->constrained('users');
            $table->decimal('published_average', 10, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('published_at')->nullable();
        });
        Schema::table('materials', function (Blueprint $table) {
            $table->string('state', 16)->default('approved');
            $table->string('reason')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users');
            $table->timestamp('checked_at')->nullable();
            $table->index(['entry_id', 'id']);
        });
        Schema::table('assignments', fn (Blueprint $table) => $table->json('draft')->nullable());
        Schema::table('scores', fn (Blueprint $table) => $table->text('comment')->nullable());
    }

    public function down(): void
    {
        Schema::table('scores', fn (Blueprint $table) => $table->dropColumn('comment'));
        Schema::table('assignments', fn (Blueprint $table) => $table->dropColumn('draft'));
        Schema::table('materials', function (Blueprint $table) {
            $table->dropIndex(['entry_id', 'id']);
            $table->dropConstrainedForeignId('checked_by');
            $table->dropColumn(['state', 'reason', 'checked_at']);
        });
        Schema::table('entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contestant_id');
            $table->dropColumn(['published_average', 'feedback', 'published_at']);
        });
    }
};
