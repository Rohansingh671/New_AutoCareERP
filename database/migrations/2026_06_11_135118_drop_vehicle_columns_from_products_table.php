<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Check if columns exist before dropping them
            if (Schema::hasColumn('products', 'vehicle_model')) {
                $table->dropColumn('vehicle_model');
            }
            
            if (Schema::hasColumn('products', 'vehicle_type')) {
                $table->dropColumn('vehicle_type');
            }
            
            if (Schema::hasColumn('products', 'motor_number')) {
                $table->dropColumn('motor_number');
            }
            
            if (Schema::hasColumn('products', 'battery_number')) {
                $table->dropColumn('battery_number');
            }
            
            if (Schema::hasColumn('products', 'controller_number')) {
                $table->dropColumn('controller_number');
            }
            
            if (Schema::hasColumn('products', 'charger_number')) {
                $table->dropColumn('charger_number');
            }
            
            if (Schema::hasColumn('products', 'vehicle_category')) {
                $table->dropColumn('vehicle_category');
            }
        });
    }

    public function down(): void
    {
        // Restore the columns in case of rollback
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'vehicle_model')) {
                $table->string('vehicle_model')->nullable();
            }
            
            if (!Schema::hasColumn('products', 'vehicle_type')) {
                $table->string('vehicle_type')->nullable();
            }
            
            if (!Schema::hasColumn('products', 'motor_number')) {
                $table->string('motor_number')->nullable();
            }
            
            if (!Schema::hasColumn('products', 'battery_number')) {
                $table->string('battery_number')->nullable();
            }
            
            if (!Schema::hasColumn('products', 'controller_number')) {
                $table->string('controller_number')->nullable();
            }
            
            if (!Schema::hasColumn('products', 'charger_number')) {
                $table->string('charger_number')->nullable();
            }
            
            if (!Schema::hasColumn('products', 'vehicle_category')) {
                $table->string('vehicle_category')->nullable();
            }
        });
    }
};