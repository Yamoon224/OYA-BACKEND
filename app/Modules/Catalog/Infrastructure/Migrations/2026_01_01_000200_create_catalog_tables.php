<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establishments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('timezone', 64);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('resources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('establishment_id')->constrained();
            $table->string('name');
            $table->string('type', 50)->index();
            $table->text('description')->nullable();
            $table->json('amenities')->nullable();
            $table->json('bedrooms')->nullable();
            $table->string('mode', 10);
            $table->unsignedInteger('capacity')->default(1);
            $table->boolean('is_exclusive')->default(true);
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('buffer_minutes')->default(0);
            // Minor currency unit: per slot in slot mode, per day in period mode.
            $table->unsignedBigInteger('price_amount')->default(0);
            $table->char('currency', 3)->default('XOF');
            $table->boolean('auto_confirm')->default(false);
            $table->unsignedInteger('min_notice_minutes')->default(120);
            $table->unsignedInteger('max_horizon_days')->default(90);
            $table->unsignedInteger('cancellation_hours')->default(24);
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resources');
        Schema::dropIfExists('establishments');
    }
};
