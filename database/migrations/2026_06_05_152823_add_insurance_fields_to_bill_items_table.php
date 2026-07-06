<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('bill_items', function (Blueprint $table) {
            // Insurance fields (mirroring warranty structure)
            $table->boolean('has_insurance')->default(false)->after('warranty_terms');
            $table->string('insurance_company_name')->nullable()->after('has_insurance');
            $table->string('policy_number')->nullable()->after('insurance_company_name');
            $table->enum('insurance_type', ['comprehensive', 'third_party', 'collision', 'liability'])->nullable()->after('policy_number');
            $table->decimal('insurance_amount', 15, 2)->nullable()->after('insurance_type');
            $table->decimal('premium_amount', 15, 2)->nullable()->after('insurance_amount');
            $table->date('insurance_start_date')->nullable()->after('premium_amount');
            $table->date('insurance_expiry_date')->nullable()->after('insurance_start_date');
            $table->enum('insurance_renewal_status', ['due', 'not_due', 'renewed'])->nullable()->after('insurance_expiry_date');
            $table->text('insurance_terms')->nullable()->after('insurance_renewal_status');
            
            // Add indexes for better performance
            $table->index('has_insurance');
            $table->index('insurance_expiry_date');
        });
    }

    public function down()
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->dropColumn([
                'has_insurance',
                'insurance_company_name',
                'policy_number',
                'insurance_type',
                'insurance_amount',
                'premium_amount',
                'insurance_start_date',
                'insurance_expiry_date',
                'insurance_renewal_status',
                'insurance_terms',
            ]);
        });
    }
};