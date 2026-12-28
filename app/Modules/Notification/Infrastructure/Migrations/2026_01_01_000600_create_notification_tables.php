<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('token', 512)->unique();
            $table->string('platform', 10);
        });
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->boolean('push')->default(true);
            $table->boolean('reminders')->default(true);
        });
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->string('key', 30)->primary();
            $table->string('subject');
            $table->text('body');
        });
        Schema::create('reminder_log', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->primary();
        });
    }

    public function down(): void
    {
        foreach (['device_tokens', 'notification_preferences', 'notification_templates', 'reminder_log'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
