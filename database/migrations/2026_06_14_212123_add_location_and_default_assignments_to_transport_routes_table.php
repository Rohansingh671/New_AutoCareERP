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
        Schema::table('transport_routes', function (Blueprint $table) {
            $table->string('start_location')->nullable();
            $table->string('end_location')->nullable();
            $table->foreignId('default_vehicle_id')->nullable()->constrained('vehicles')->onDelete('set null');
            $table->foreignId('default_driver_id')->nullable()->constrained('drivers')->onDelete('set null');
            $table->foreignId('default_conductor_id')->nullable()->constrained('drivers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_routes', function (Blueprint $table) {
            $table->dropForeign(['default_vehicle_id']);
            $table->dropForeign(['default_driver_id']);
            $table->dropForeign(['default_conductor_id']);
            $table->dropColumn([
                'start_location',
                'end_location',
                'default_vehicle_id',
                'default_driver_id',
                'default_conductor_id'
            ]);
        });
    }
};