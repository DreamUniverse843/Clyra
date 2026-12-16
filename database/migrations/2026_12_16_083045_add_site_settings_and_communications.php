<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installation', function (Blueprint $table) {
            $table->string('description')->nullable();
            $table->string('site_url', 500)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('footer')->nullable();
            $table->string('default_locale', 12)->default('zh_CN');
            $table->string('navbar_color', 20)->default('cyan');
            $table->string('sidebar_color', 20)->default('maroon');
            $table->unsignedInteger('upload_limit_mb')->default(100);
        });

        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('author_id')->constrained('users');
            $table->string('kind', 20);
            $table->string('status', 20);
            $table->string('title');
            $table->text('content');
            $table->string('title_en')->nullable();
            $table->text('content_en')->nullable();
            $table->string('receiver', 20);
            $table->string('target')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'kind', 'published_at']);
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->foreignId('communication_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('read_at')->nullable();
            $table->primary(['communication_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_recipients');
        Schema::dropIfExists('communications');
        Schema::table('installation', function (Blueprint $table) {
            $table->dropColumn(['description', 'site_url', 'contact_email', 'footer', 'default_locale', 'navbar_color', 'sidebar_color', 'upload_limit_mb']);
        });
    }
};
