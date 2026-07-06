<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Check if the table exists first
        if (!Schema::hasTable('product_items_yatayat_insurance')) {
            return;
        }
        
        // Only drop columns that actually exist
        $columnsToDrop = [
            'has_insurance',
            'insurance_company_name',
            'policy_number',
            'insurance_type',
            'insurance_amount',
            'premium_amount',
            'start_date',
            'expiry_date',
            'renewal_status',
        ];
        
        $existingColumns = Schema::getColumnListing('product_items_yatayat_insurance');
        $columnsExist = array_intersect($columnsToDrop, $existingColumns);
        
        if (!empty($columnsExist)) {
            Schema::table('product_items_yatayat_insurance', function (Blueprint $table) use ($columnsExist) {
                $table->dropColumn($columnsExist);
            });
        }
    }

    public function down()
    {
        // Check if the table exists
        if (!Schema::hasTable('product_items_yatayat_insurance')) {
            return;
        }
        
        // Check if columns already exist before adding
        $existingColumns = Schema::getColumnListing('product_items_yatayat_insurance');
        
        Schema::table('product_items_yatayat_insurance', function (Blueprint $table) use ($existingColumns) {
            // Only add columns that don't already exist
            if (!in_array('has_insurance', $existingColumns)) {
                $table->boolean('has_insurance')->default(false)->after('number_plate_photo');
            }
            if (!in_array('insurance_company_name', $existingColumns)) {
                $table->string('insurance_company_name')->nullable()->after('has_insurance');
            }
            if (!in_array('policy_number', $existingColumns)) {
                $table->string('policy_number')->nullable()->after('insurance_company_name');
            }
            if (!in_array('insurance_type', $existingColumns)) {
                $table->enum('insurance_type', ['comprehensive', 'third_party', 'collision', 'liability'])->nullable()->after('policy_number');
            }
            if (!in_array('insurance_amount', $existingColumns)) {
                $table->decimal('insurance_amount', 15, 2)->nullable()->after('insurance_type');
            }
            if (!in_array('premium_amount', $existingColumns)) {
                $table->decimal('premium_amount', 15, 2)->nullable()->after('insurance_amount');
            }
            if (!in_array('start_date', $existingColumns)) {
                $table->date('start_date')->nullable()->after('premium_amount');
            }
            if (!in_array('expiry_date', $existingColumns)) {
                $table->date('expiry_date')->nullable()->after('start_date');
            }
            if (!in_array('renewal_status', $existingColumns)) {
                $table->enum('renewal_status', ['due', 'not_due', 'renewed'])->nullable()->after('expiry_date');
            }
        });
    }
};