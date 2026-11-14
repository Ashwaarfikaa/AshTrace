<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('restrict');
            $table->string('type', 40)->index();            // CUSTOMS_HOLD, WEATHER_DELAY, ...
            $table->string('severity', 20)->index();        // LOW, MEDIUM, HIGH
            $table->string('status', 20)->default('OPEN')->index(); // OPEN, INVESTIGATING, RESOLVED
            $table->string('title', 150);
            $table->text('description');
            $table->dateTime('detected_at')->index();
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reported_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['shipment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_exceptions');
    }
};
