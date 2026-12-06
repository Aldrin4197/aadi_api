<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wanted_post_photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('wanted_post_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position');
            $table->unique(['wanted_post_id', 'position']);
        });

        Schema::create('wanted_post_likes', function (Blueprint $table) {
            $table->foreignUlid('wanted_post_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['wanted_post_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wanted_post_likes');
        Schema::dropIfExists('wanted_post_photos');
    }
};
