<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            // Add new component warranty fields
            $table->integer('battery_warranty_duration')->nullable()->after('warranty_duration');
            $table->integer('motor_warranty_duration')->nullable()->after('battery_warranty_duration');
            $table->integer('controller_warranty_duration')->nullable()->after('motor_warranty_duration');
            $table->integer('converter_warranty_duration')->nullable()->after('controller_warranty_duration');
            
            // Note: Keep warranty_duration for backward compatibility
            // You can decide to drop it later after data migration
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'battery_warranty_duration',
                'motor_warranty_duration',
                'controller_warranty_duration',
                'converter_warranty_duration'
            ]);
        });
    }
};