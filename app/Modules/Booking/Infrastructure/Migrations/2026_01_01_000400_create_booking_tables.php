<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->unique();
            $table->unsignedBigInteger('client_id')->nullable()->index();
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->unsignedBigInteger('resource_id');
            $table->string('resource_name');
            $table->unsignedBigInteger('establishment_id');
            $table->string('timezone', 64);
            $table->unsignedBigInteger('allocation_id');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('party_size');
            $table->string('status', 20);
            $table->unsignedBigInteger('price_amount');
            $table->unsignedBigInteger('unit_price_amount');
            $table->char('currency', 3);
            $table->unsignedInteger('cancellation_hours');
            $table->boolean('auto_confirm');
            $table->dateTime('expires_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('idempotency_key', 100);
            $table->char('request_hash', 64);
            $table->timestamps();

            $table->unique(['created_by', 'idempotency_key']);
            $table->index(['establishment_id', 'starts_at']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('booking_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('reason', 500)->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_transitions');
        Schema::dropIfExists('bookings');
    }
};
