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
        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // e.g. POL-SEA, NEX-AIR
            $table->string('name', 150);
            $table->string('mode', 20)->default('SEA'); // SEA, AIR, ROAD, MULTIMODAL
            $table->string('contact_email', 150);
            $table->string('contact_phone', 50)->nullable();
            $table->string('tracking_url_template')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};

