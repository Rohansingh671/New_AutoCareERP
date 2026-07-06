<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Task 1.2: Add customer_pan to bills and quotations
        Schema::table('bills', function (Blueprint $table) {
            $table->string('customer_pan', 9)->nullable()->after('customer_address');
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->string('customer_pan', 9)->nullable()->after('customer_address');
        });

        // Task 1.3: Add print_count to bills
        Schema::table('bills', function (Blueprint $table) {
            $table->unsignedInteger('print_count')->default(0)->after('notes');
        });

        // Task 1.4: Add lock fields to bills
        Schema::table('bills', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false)->after('print_count');
            $table->timestamp('locked_at')->nullable()->after('is_locked');
        });

        // Task 1.6: Add vat_type to products
        Schema::table('products', function (Blueprint $table) {
            $table->enum('vat_type', ['vatable', 'exempt', 'zero_rated'])->default('vatable')->after('tax_rate');
        });

        // Task 1.7: Add supplier_pan to purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('supplier_pan', 9)->nullable()->after('supplier_address');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['customer_pan', 'print_count', 'is_locked', 'locked_at']);
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn('customer_pan');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('vat_type');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('supplier_pan');
        });
    }
};
