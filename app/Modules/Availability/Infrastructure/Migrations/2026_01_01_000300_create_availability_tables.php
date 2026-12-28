<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resource_id')->index();
            $table->unsignedTinyInteger('weekday');
            // Local wall-clock time, as minutes since midnight (1440 = end of day).
            $table->unsignedSmallInteger('opens_at_minute');
            $table->unsignedSmallInteger('closes_at_minute');
        });

        Schema::create('closures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('establishment_id');
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->index(['establishment_id', 'starts_at']);
        });

        Schema::create('allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resource_id');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('is_exclusive');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->index(['resource_id', 'released_at', 'ends_at']);
        });

        // One row per resource, locked by every transaction that changes its occupancy.
        Schema::create('resource_locks', function (Blueprint $table) {
            $table->unsignedBigInteger('resource_id')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_locks');
        Schema::dropIfExists('allocations');
        Schema::dropIfExists('closures');
        Schema::dropIfExists('schedules');
    }
};
