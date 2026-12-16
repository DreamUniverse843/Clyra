<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mailbox_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('address');
            foreach (['smtp', 'pop3'] as $protocol) {
                $table->string($protocol.'_host');
                $table->unsignedInteger($protocol.'_port');
                $table->string($protocol.'_security', 12);
                $table->string($protocol.'_username');
                $table->text($protocol.'_password');
            }
            $table->boolean('enabled');
            $table->boolean('auto_reply');
            $table->text('receipt')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->boolean('sync_failed')->default(false);
        });

        Schema::create('mailbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('mailbox')->index();
            $table->char('fingerprint', 64)->unique();
            $table->string('direction', 10);
            $table->string('status', 16);
            $table->boolean('automatic')->default(false);
            $table->string('contact')->nullable();
            $table->string('subject')->nullable();
            $table->mediumText('body')->nullable();
            $table->string('message_id')->nullable();
            $table->foreignId('reply_to')->nullable()->constrained('mailbox_messages');
            $table->timestamp('created_at');
            $table->index(['direction', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mailbox_messages');
        Schema::dropIfExists('mailbox_settings');
    }
};
