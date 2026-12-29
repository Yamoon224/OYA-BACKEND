<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('resource_id')->index();
            $table->uuid('user_id')->index();
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->timestamps();
            // One opinion per person and per resource, which they may rewrite.
            $table->unique(['resource_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
