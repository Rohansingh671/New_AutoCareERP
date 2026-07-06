<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {

            // ========== VEHICLE BASIC ==========
            if (!Schema::hasColumn('products', 'vehicle_id')) {
                $table->string('vehicle_id')->nullable()->after('description');
            }
            if (!Schema::hasColumn('products', 'vehicle_model')) {
                $table->string('vehicle_model')->nullable();
            }
            if (!Schema::hasColumn('products', 'vehicle_type')) {
                $table->string('vehicle_type')->nullable();
            }
            if (!Schema::hasColumn('products', 'brand_name')) {
                $table->string('brand_name')->nullable();
            }
            if (!Schema::hasColumn('products', 'color')) {
                $table->string('color')->nullable();
            }

            // ========== VEHICLE NUMBERS ==========
            if (!Schema::hasColumn('products', 'chassis_number')) {
                $table->string('chassis_number')->nullable();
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
            if (!Schema::hasColumn('products', 'key_number')) {
                $table->string('key_number')->nullable();
            }

            // ========== VEHICLE DETAILS ==========
            if (!Schema::hasColumn('products', 'manufacturing_year')) {
                $table->integer('manufacturing_year')->nullable();
            }
            if (!Schema::hasColumn('products', 'vehicle_capacity')) {
                $table->string('vehicle_capacity')->nullable();
            }
            if (!Schema::hasColumn('products', 'battery_capacity')) {
                $table->string('battery_capacity')->nullable();
            }
            if (!Schema::hasColumn('products', 'vehicle_category')) {
                $table->string('vehicle_category')->nullable();
            }

            if (!Schema::hasColumn('products', 'vehicle_status')) {
                $table->enum('vehicle_status', [
                    'in_stock',
                    'sold',
                    'reserved',
                    'service_center',
                    'claim_pending'
                ])->default('in_stock');
            }

            // ========== DOCUMENTS ==========
            if (!Schema::hasColumn('products', 'bill_book')) {
                $table->string('bill_book')->nullable();
            }
            if (!Schema::hasColumn('products', 'customs_paper')) {
                $table->string('customs_paper')->nullable();
            }
            if (!Schema::hasColumn('products', 'tax_invoice')) {
                $table->string('tax_invoice')->nullable();
            }
            if (!Schema::hasColumn('products', 'warranty_card')) {
                $table->string('warranty_card')->nullable();
            }
            if (!Schema::hasColumn('products', 'insurance_copy')) {
                $table->string('insurance_copy')->nullable();
            }
            if (!Schema::hasColumn('products', 'yatayat_documents')) {
                $table->string('yatayat_documents')->nullable();
            }
            if (!Schema::hasColumn('products', 'service_history')) {
                $table->json('service_history')->nullable();
            }

            // ========== INDEXES ==========
            $table->index('vehicle_id');
            $table->index('vehicle_type');
            $table->index('vehicle_status');
            $table->index('chassis_number');
            $table->index('manufacturing_year');
            $table->index('brand_name');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {

            $table->dropColumn([
                'vehicle_id',
                'vehicle_model',
                'vehicle_type',
                'brand_name',
                'color',
                'chassis_number',
                'motor_number',
                'battery_number',
                'controller_number',
                'charger_number',
                'key_number',
                'manufacturing_year',
                'vehicle_capacity',
                'battery_capacity',
                'vehicle_category',
                'vehicle_status',
                'bill_book',
                'customs_paper',
                'tax_invoice',
                'warranty_card',
                'insurance_copy',
                'yatayat_documents',
                'service_history'
            ]);
        });
    }
};