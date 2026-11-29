<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `address` stays the city (used by search filters). These optional columns let
 * the public space page show the venue's exact position on a map.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->string('street_address')->nullable()->after('address');
            $table->decimal('latitude', 10, 7)->nullable()->after('street_address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->dropColumn(['street_address', 'latitude', 'longitude']);
        });
    }
};
