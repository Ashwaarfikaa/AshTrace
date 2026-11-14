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
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->string('description', 255);
            $table->string('hs_code', 20)->nullable(); // Harmonized System Code for customs
            $table->integer('quantity')->default(1);
            $table->decimal('weight_kg', 10, 2);
            $table->string('package_type', 50)->default('PALLET'); // PALLET, CONTAINER_20FT, BOX, DRUM
            $table->timestamps();

            $table->index('shipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};

