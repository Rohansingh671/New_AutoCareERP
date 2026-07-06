<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('bill_items', function (Blueprint $table) {
            // Component warranty durations (in months)
            $table->integer('battery_warranty_duration')->nullable()->after('warranty_duration');
            $table->integer('motor_warranty_duration')->nullable()->after('battery_warranty_duration');
            $table->integer('controller_warranty_duration')->nullable()->after('motor_warranty_duration');
            $table->integer('converter_warranty_duration')->nullable()->after('controller_warranty_duration');
            
            // Component warranty end dates (for quick querying)
            $table->date('battery_warranty_end_date')->nullable()->after('battery_warranty_duration');
            $table->date('motor_warranty_end_date')->nullable()->after('motor_warranty_duration');
            $table->date('controller_warranty_end_date')->nullable()->after('controller_warranty_duration');
            $table->date('converter_warranty_end_date')->nullable()->after('converter_warranty_duration');
        });
    }

    public function down()
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->dropColumn([
                'battery_warranty_duration', 
                'motor_warranty_duration',
                'controller_warranty_duration',
                'converter_warranty_duration',
                'battery_warranty_end_date',
                'motor_warranty_end_date',
                'controller_warranty_end_date',
                'converter_warranty_end_date'
            ]);
        });
    }
};