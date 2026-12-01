<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->string('dedupe_key')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_unread_lookup_index');
            $table->index(['notifiable_type', 'notifiable_id', 'created_at'], 'notifications_feed_index');
            $table->unique(
                ['notifiable_type', 'notifiable_id', 'dedupe_key'],
                'notifications_notifiable_dedupe_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
