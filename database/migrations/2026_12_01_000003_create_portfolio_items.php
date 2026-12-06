<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('service', 20);
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->string('availability', 20);
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('portfolio_photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('portfolio_item_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_photos');
        Schema::dropIfExists('portfolio_items');
    }
};
