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
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('restrict');
            $table->string('status', 30)->index(); // CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED, CANCELLED, EXCEPTION
            $table->foreignId('location_id')->nullable()->constrained('locations')->onDelete('set null');
            $table->string('location_name', 255); // Free text or denormalized location title
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('event_timestamp')->index(); // Stored in UTC
            $table->text('description'); // e.g. "Vessel departed Singapore PSA Terminal"
            $table->text('remarks')->nullable(); // Additional operational notes
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->timestamps();

            // Composite index for fast chronological timeline queries
            $table->index(['shipment_id', 'event_timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};

