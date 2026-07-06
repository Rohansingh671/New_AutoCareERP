<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('bill_items', function (Blueprint $table) {
            // Add missing component warranty flag columns
            if (!Schema::hasColumn('bill_items', 'has_battery_warranty')) {
                $table->boolean('has_battery_warranty')->default(false)->after('has_warranty');
            }
            
            if (!Schema::hasColumn('bill_items', 'has_motor_warranty')) {
                $table->boolean('has_motor_warranty')->default(false)->after('has_battery_warranty');
            }
            
            if (!Schema::hasColumn('bill_items', 'has_controller_warranty')) {
                $table->boolean('has_controller_warranty')->default(false)->after('has_motor_warranty');
            }
            
            if (!Schema::hasColumn('bill_items', 'has_converter_warranty')) {
                $table->boolean('has_converter_warranty')->default(false)->after('has_controller_warranty');
            }
        });
    }

    public function down()
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->dropColumn([
                'has_battery_warranty',
                'has_motor_warranty',
                'has_controller_warranty',
                'has_converter_warranty',
            ]);
        });
    }
};