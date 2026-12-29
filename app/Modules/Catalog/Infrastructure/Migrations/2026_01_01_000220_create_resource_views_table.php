<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_views', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('resource_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('label', 60)->nullable();
            $table->string('path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_views');
    }
};
