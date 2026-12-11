<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use NotificationChannels\WebPush\PushSubscription;

/**
 * Langganan Web Push per perangkat (untuk pengingat saat aplikasi ditutup).
 *
 * Diadaptasi dari stub laravel-notification-channels/webpush, dengan
 * uuidMorphs karena users.id bertipe UUID.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('webpush.table_name', 'push_subscriptions'), function (Blueprint $table) {
            $table->id();
            $table->uuidMorphs('subscribable', 'push_subscriptions_subscribable_morph_idx');
            $table->string('endpoint', PushSubscription::ENDPOINT_MAX_LENGTH)->unique();
            $table->string('public_key')->nullable();
            $table->string('auth_token')->nullable();
            $table->string('content_encoding')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('webpush.table_name', 'push_subscriptions'));
    }
};
