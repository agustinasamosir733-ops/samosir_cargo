<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->string('location', 180)->nullable()->after('location_name');
            $table->foreignId('created_by')->nullable()->after('recorded_by')->constrained('users')->nullOnDelete();
            $table->string('tracking_source', 20)->default('MANUAL')->after('event_type')->index();
            $table->boolean('is_simulation')->default(false)->after('tracking_source')->index();
            $table->decimal('speed_kmh', 6, 2)->nullable()->after('longitude');
            $table->decimal('heading', 5, 2)->nullable()->after('speed_kmh');
        });

        // Backfill normalized location & created_by columns on existing rows without touching history.
        DB::table('tracking_events')->update([
            'location' => DB::raw('location_name'),
            'created_by' => DB::raw('recorded_by'),
        ]);
    }

    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'location',
                'created_by',
                'tracking_source',
                'is_simulation',
                'speed_kmh',
                'heading',
            ]);
        });
    }
};
