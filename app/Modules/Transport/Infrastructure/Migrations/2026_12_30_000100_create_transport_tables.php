<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxis', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('driver_name', 80);
            $table->string('phone', 30);
            $table->string('vehicle', 80);
            $table->string('plate', 20)->unique();
            $table->unsignedTinyInteger('seats')->default(4);
            $table->decimal('base_latitude', 10, 7);
            $table->decimal('base_longitude', 10, 7);
            $table->decimal('live_latitude', 10, 7)->nullable();
            $table->decimal('live_longitude', 10, 7)->nullable();
            $table->timestamp('live_at')->nullable();
            // Set by the driver: ready to take a ride.
            $table->boolean('available')->default(true);
            // Set by the staff: listed at all.
            $table->boolean('active')->default(true);
            // Raised to revoke the link given to a driver.
            $table->unsignedInteger('link_version')->default(1);
            $table->timestamps();
        });

        Schema::create('transfer_fares', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('origin', 120);
            $table->string('destination', 120);
            $table->unsignedInteger('price_amount');
            $table->char('currency', 3)->default('XOF');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('rides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 12)->unique();
            $table->uuid('taxi_id')->index();
            $table->uuid('client_id')->nullable()->index();
            $table->string('passenger_name', 80);
            $table->string('passenger_phone', 30)->index();
            $table->decimal('pickup_latitude', 10, 7);
            $table->decimal('pickup_longitude', 10, 7);
            $table->string('pickup_note', 200)->nullable();
            $table->string('destination', 200);
            // Copied from the fare: a later change of price does not touch this ride.
            $table->string('fare_label', 250)->nullable();
            $table->unsignedInteger('price_amount')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('status', 12)->index();
            $table->string('call_status', 12);
            $table->string('idempotency_key', 100)->unique();
            $table->char('request_hash', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rides');
        Schema::dropIfExists('transfer_fares');
        Schema::dropIfExists('taxis');
    }
};
