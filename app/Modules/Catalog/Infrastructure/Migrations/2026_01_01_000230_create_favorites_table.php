<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No foreign key on the user: accounts belong to the Identity module, which announces deletions.
        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->foreignUuid('resource_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->primary(['user_id', 'resource_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
