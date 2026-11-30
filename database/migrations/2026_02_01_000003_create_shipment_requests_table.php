<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('users')->cascadeOnDelete(); // the operator chosen by the customer
            $table->string('origin_text', 150);
            $table->string('destination_text', 150);
            $table->string('transport_mode', 10);
            $table->string('cargo_type', 80);
            $table->decimal('weight_kg', 12, 2);
            $table->decimal('volume_cbm', 12, 2)->nullable();
            $table->date('preferred_departure_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('PENDING')->index();
            $table->text('response_note')->nullable();
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['operator_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_requests');
    }
};
