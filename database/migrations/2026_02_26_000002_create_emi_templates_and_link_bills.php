<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // EMI Templates - pre-made EMI plans that can be quickly applied
        Schema::create('emi_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name'); // e.g., "6 Month @ 12%", "12 Month Zero Interest"
            $table->text('description')->nullable();
            $table->decimal('interest_rate', 6, 2)->default(0);
            $table->enum('interest_type', ['flat', 'reducing'])->default('flat');
            $table->integer('tenure_months');
            $table->decimal('down_payment_percentage', 5, 2)->default(0); // % of total
            $table->decimal('processing_fee', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        // Link EMIs to Bills
        Schema::table('bills', function (Blueprint $table) {
            $table->boolean('has_emi')->default(false)->after('notes');
            $table->foreignId('emi_id')->nullable()->after('has_emi')->constrained('emis')->onDelete('set null');
            $table->foreignId('emi_template_id')->nullable()->after('emi_id')->constrained('emi_templates')->onDelete('set null');
            $table->decimal('emi_down_payment', 12, 2)->default(0)->after('emi_template_id');
            $table->decimal('emi_financed_amount', 12, 2)->default(0)->after('emi_down_payment');
        });

        // Add bill_id to emis table for back-reference
        Schema::table('emis', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->after('company_id')->constrained('bills')->onDelete('set null');
        });

        // Add warranty info to bill items
        Schema::table('bill_items', function (Blueprint $table) {
            $table->boolean('has_warranty')->default(false)->after('total');
            $table->integer('warranty_duration')->nullable()->after('has_warranty'); // months
            $table->string('warranty_type')->nullable()->after('warranty_duration');
            $table->date('warranty_start_date')->nullable()->after('warranty_type');
            $table->date('warranty_end_date')->nullable()->after('warranty_start_date');
            $table->string('serial_number')->nullable()->after('warranty_end_date');
        });
    }

    public function down(): void
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->dropColumn(['has_warranty', 'warranty_duration', 'warranty_type', 'warranty_start_date', 'warranty_end_date', 'serial_number']);
        });

        Schema::table('emis', function (Blueprint $table) {
            $table->dropForeign(['bill_id']);
            $table->dropColumn('bill_id');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropForeign(['emi_id']);
            $table->dropForeign(['emi_template_id']);
            $table->dropColumn(['has_emi', 'emi_id', 'emi_template_id', 'emi_down_payment', 'emi_financed_amount']);
        });

        Schema::dropIfExists('emi_templates');
    }
};
