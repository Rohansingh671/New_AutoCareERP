<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('tax_number', 100)->nullable()->after('vat_number');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->string('billing_name')->nullable()->after('customer_name');
            $table->string('customer_tax_number', 100)->nullable()->after('customer_vat');
            $table->boolean('is_personal_billing')->default(false)->after('customer_tax_number');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['billing_name', 'customer_tax_number', 'is_personal_billing']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('tax_number');
        });
    }
};
