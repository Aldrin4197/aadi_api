<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wanted_posts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('service', 20);
            $table->string('title', 120);
            $table->text('details')->nullable();
            $table->string('city', 120);
            $table->date('needed_on')->nullable();
            $table->unsignedInteger('budget')->nullable();
            $table->string('status', 10)->default('open');
            $table->timestamps();
            $table->index(['status', 'service', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('listing_conversations', function (Blueprint $table) {
            $table->string('source', 10)->default('listing');
        });
    }

    public function down(): void
    {
        Schema::table('listing_conversations', function (Blueprint $table) {
            $table->dropColumn('source');
        });
        Schema::dropIfExists('wanted_posts');
    }
};
