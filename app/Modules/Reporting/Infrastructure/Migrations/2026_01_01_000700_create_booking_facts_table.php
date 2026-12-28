<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_facts', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->primary();
            $table->unsignedBigInteger('establishment_id');
            $table->unsignedBigInteger('resource_id');
            $table->string('resource_name');
            $table->string('status', 20);
            $table->dateTime('starts_at');
            $table->unsignedInteger('minutes');
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->index(['establishment_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_facts');
    }
};
