<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // UN/LOCODE e.g. IDTPP, SGSIN, NLRTM
            $table->string('name', 150); // e.g. Port of Tanjung Priok
            $table->string('country_code', 2)->index(); // ISO 3166-1 alpha-2, e.g. ID, NL, SG
            $table->string('city', 100)->index();
            $table->string('type', 20)->default('PORT')->index(); // PORT, AIRPORT, WAREHOUSE, CITY
            $table->decimal('latitude', 10, 7); // Validated -90.0000000 to 90.0000000
            $table->decimal('longitude', 10, 7); // Validated -180.0000000 to 180.0000000
            $table->string('timezone', 50)->default('UTC'); // e.g. Asia/Jakarta, Europe/Amsterdam
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};

