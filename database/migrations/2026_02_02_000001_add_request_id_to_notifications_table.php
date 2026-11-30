<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Notifications about a shipment request show its status and (for the chosen operator) the reply buttons.
            $table->foreignId('shipment_request_id')->nullable()->after('shipment_id')->constrained('shipment_requests')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipment_request_id');
        });
    }
};
