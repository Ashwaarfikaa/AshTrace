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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 30)->unique(); // e.g. CT-2026-000101
            $table->foreignId('customer_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('carrier_id')->constrained('carriers')->onDelete('restrict');
            $table->foreignId('origin_id')->constrained('locations')->onDelete('restrict');
            $table->foreignId('destination_id')->constrained('locations')->onDelete('restrict');
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->onDelete('set null');

            $table->string('cargo_type', 100); // e.g. Electronics, Garment, Automotive Parts
            $table->string('transport_mode', 20)->default('SEA')->index(); // SEA, AIR, ROAD
            $table->decimal('total_weight_kg', 12, 2)->default(0.00);
            $table->decimal('total_volume_cbm', 10, 2)->default(0.00);

            $table->dateTime('expected_departure')->index();
            $table->dateTime('expected_arrival')->index();
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('actual_arrival')->nullable();

            $table->string('current_status', 30)->default('CREATED')->index();
            $table->boolean('is_delayed')->default(false)->index();
            $table->integer('delay_hours')->default(0);
            $table->string('delay_severity', 20)->default('NONE')->index(); // NONE, LOW, MEDIUM, HIGH
            $table->string('delay_reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            // Composite indexes for common dashboard & report filtering
            $table->index(['current_status', 'is_delayed']);
            $table->index(['origin_id', 'destination_id']);
            $table->index(['customer_id', 'current_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

