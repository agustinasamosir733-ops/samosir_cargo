<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->string('reference_number', 80)->nullable()->index();

            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('cargo_type', 80);
            $table->decimal('total_weight', 12, 2);
            $table->decimal('total_volume', 12, 3);

            $table->dateTime('expected_departure')->nullable();
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('expected_arrival')->index();
            $table->dateTime('estimated_arrival')->nullable();
            $table->dateTime('actual_arrival')->nullable();

            $table->string('status', 30)->default('CREATED')->index();
            $table->boolean('is_delayed')->default(false)->index();
            $table->decimal('delay_hours', 8, 2)->default(0);
            $table->string('delay_severity', 20)->nullable()->index();
            $table->string('delay_reason', 255)->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'expected_arrival']);
            $table->index(['customer_id', 'status']);
            $table->index(['carrier_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
