<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('listing_availability_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('service', 20);
            $table->ulid('listing_id');
            $table->timestamps();
            $table->unique(['user_id', 'service', 'listing_id']);
            $table->index(['service', 'listing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_availability_alerts');
    }
};
