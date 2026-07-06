<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::table('jobs', function (Blueprint $table) {
            // First, ensure customer_vat exists (add it if not)
            if (!Schema::hasColumn('jobs', 'customer_vat')) {
                // Check if customer_tax_number exists and rename it
                if (Schema::hasColumn('jobs', 'customer_tax_number')) {
                    $table->renameColumn('customer_tax_number', 'customer_vat');
                } else {
                    // Add customer_vat if neither exists
                    $table->string('customer_vat')->nullable();
                }
            }
        });

        // Now add other columns only if they don't exist
        Schema::table('jobs', function (Blueprint $table) {
            if (!Schema::hasColumn('jobs', 'vehicle_colour')) {
                $table->string('vehicle_colour')->nullable()->after('vehicle_model');
            }
            if (!Schema::hasColumn('jobs', 'year')) {
                $table->integer('year')->nullable()->after('vin_number');
            }
            if (!Schema::hasColumn('jobs', 'millage')) {
                $table->integer('millage')->nullable()->after('year');
            }
            if (!Schema::hasColumn('jobs', 'power_value')) {
                $table->integer('power_value')->nullable()->after('fuel_battery_type');
            }
            if (!Schema::hasColumn('jobs', 'purpose')) {
                $table->json('purpose')->nullable()->after('power_value');
            }
            if (!Schema::hasColumn('jobs', 'reported_defects')) {
                $table->text('reported_defects')->nullable()->after('purpose');
            }
            if (!Schema::hasColumn('jobs', 'completed_actions')) {
                $table->text('completed_actions')->nullable()->after('reported_defects');
            }
            if (!Schema::hasColumn('jobs', 'pending_defects')) {
                $table->text('pending_defects')->nullable()->after('completed_actions');
            }
            if (!Schema::hasColumn('jobs', 'inspection_report')) {
                $table->text('inspection_report')->nullable()->after('pending_defects');
            }
            if (!Schema::hasColumn('jobs', 'technician_name')) {
                $table->string('technician_name')->nullable()->after('inspection_report');
            }
            if (!Schema::hasColumn('jobs', 'supervisor')) {
                $table->string('supervisor')->nullable()->after('technician_name');
            }
            if (!Schema::hasColumn('jobs', 'contact_person')) {
                $table->string('contact_person')->nullable()->after('supervisor');
            }
            if (!Schema::hasColumn('jobs', 'person_contact_number')) {
                $table->string('person_contact_number')->nullable()->after('contact_person');
            }
            if (!Schema::hasColumn('jobs', 'job_status')) {
                $table->string('job_status')->default('pending')->after('status');
            }
        });
    }

    public function down()
    {
        Schema::table('jobs', function (Blueprint $table) {
            $columns = ['vehicle_colour', 'year', 'millage', 'power_value', 'purpose',
                'reported_defects', 'completed_actions', 'pending_defects',
                'inspection_report', 'technician_name', 'supervisor',
                'contact_person', 'person_contact_number', 'job_status'];
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('jobs', $column)) {
                    $table->dropColumn($column);
                }
            }
            
            // Optionally rename customer_vat back
            if (Schema::hasColumn('jobs', 'customer_vat')) {
                $table->renameColumn('customer_vat', 'customer_tax_number');
            }
        });
    }
};