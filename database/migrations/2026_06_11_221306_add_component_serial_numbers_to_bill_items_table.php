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
        Schema::table('bill_items', function (Blueprint $table) {
            // Check and add battery_serial_numbers column if it doesn't exist
            if (!Schema::hasColumn('bill_items', 'battery_serial_numbers')) {
                $table->text('battery_serial_numbers')->nullable()->after('converter_warranty_end_date');
            }
            
            // Check and add motor_number column if it doesn't exist
            if (!Schema::hasColumn('bill_items', 'motor_number')) {
                $table->string('motor_number', 255)->nullable()->after('battery_serial_numbers');
            }
            
            // Check and add controller_number column if it doesn't exist
            if (!Schema::hasColumn('bill_items', 'controller_number')) {
                $table->string('controller_number', 255)->nullable()->after('motor_number'); 
            }
            
            // Check and add converter_number column if it doesn't exist
            if (!Schema::hasColumn('bill_items', 'converter_number')) {
                $table->string('converter_number', 255)->nullable()->after('controller_number');
            }
            
            // NO INDEXES - to avoid key length issues
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $columns = [];
            
            if (Schema::hasColumn('bill_items', 'battery_serial_numbers')) {
                $columns[] = 'battery_serial_numbers';
            }
            if (Schema::hasColumn('bill_items', 'motor_number')) {
                $columns[] = 'motor_number';
            }
            if (Schema::hasColumn('bill_items', 'controller_number')) {
                $columns[] = 'controller_number';
            }
            if (Schema::hasColumn('bill_items', 'converter_number')) {
                $columns[] = 'converter_number';
            }
            
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};