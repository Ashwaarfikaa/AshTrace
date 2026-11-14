<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Deactivated accounts cannot sign in (admin user management).
            $table->boolean('is_active')->default(true)->after('company_name')->index();
        });

        Schema::table('shipments', function (Blueprint $table) {
            // Latest ETA computed by EtaService (carrier ETA / departure slip / overdue rule).
            $table->dateTime('estimated_arrival')->nullable()->after('actual_arrival');
            // Soft delete: tracking history must survive the removal of a shipment record.
            $table->softDeletes();
        });

        Schema::table('tracking_events', function (Blueprint $table) {
            // STATUS_CHANGE | CHECKPOINT | EXCEPTION | RESOLUTION
            $table->string('event_type', 30)->default('STATUS_CHANGE')->after('status')->index();
            // Updated ETA reported by the carrier together with this event (optional).
            $table->dateTime('estimated_arrival')->nullable()->after('event_timestamp');
            $table->unsignedBigInteger('exception_id')->nullable()->after('created_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->dropColumn(['event_type', 'estimated_arrival', 'exception_id']);
        });
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('estimated_arrival');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
