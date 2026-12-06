<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->string('price_unit', 20)->default('month');
        });
        Schema::table('provider_records', function (Blueprint $table) {
            $table->string('rent_period', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('provider_records', fn (Blueprint $table) => $table->dropColumn('rent_period'));
        Schema::table('listings', fn (Blueprint $table) => $table->dropColumn('price_unit'));
    }
};
