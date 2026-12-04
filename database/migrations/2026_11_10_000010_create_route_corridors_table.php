<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_corridors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('transport_mode', 20)->default('sea')->index();
            $table->string('status', 20)->default('ACTIVE')->index();
            $table->string('advisory', 255)->nullable();
            $table->json('waypoints');
            $table->foreignId('detour_corridor_id')->nullable()->constrained('route_corridors')->nullOnDelete();
            $table->decimal('extra_hours', 6, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_corridors');
    }
};
