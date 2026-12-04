<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('transport_mode', 20)->default('sea')->after('carrier_id')->index();
            $table->string('vehicle_name', 100)->nullable()->after('transport_mode');
            $table->string('voyage_number', 40)->nullable()->after('vehicle_name');
            $table->foreignId('corridor_id')->nullable()->after('voyage_number')->constrained('route_corridors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('corridor_id');
            $table->dropColumn(['transport_mode', 'vehicle_name', 'voyage_number']);
        });
    }
};
