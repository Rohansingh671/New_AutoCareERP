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
        // Add VAT fields to bills table
        Schema::table('bills', function (Blueprint $table) {
            $table->string('customer_vat', 15)->nullable()->after('customer_pan');
            $table->decimal('vat_rate', 5, 2)->default(13)->after('discount_amount');
        });

        // Add VAT fields to quotations table
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('customer_vat', 15)->nullable()->after('customer_pan');
            $table->decimal('vat_rate', 5, 2)->default(13)->after('discount_amount');
        });

        // Add VAT fields to proforma_invoices table if it exists
        if (Schema::hasTable('proforma_invoices')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('proforma_invoices', 'customer_vat')) {
                    $table->string('customer_vat', 15)->nullable()->after('customer_pan');
                }
                if (!Schema::hasColumn('proforma_invoices', 'vat_rate')) {
                    $table->decimal('vat_rate', 5, 2)->default(13)->after('discount_amount');
                }
            });
        }

        // Add VAT fields to recurring_invoices table if it exists
        if (Schema::hasTable('recurring_invoices')) {
            Schema::table('recurring_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('recurring_invoices', 'customer_vat')) {
                    $table->string('customer_vat', 15)->nullable()->after('customer_pan');
                }
                if (!Schema::hasColumn('recurring_invoices', 'vat_rate')) {
                    $table->decimal('vat_rate', 5, 2)->default(13)->after('discount_amount');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['customer_vat', 'vat_rate']);
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn(['customer_vat', 'vat_rate']);
        });

        if (Schema::hasTable('proforma_invoices')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                if (Schema::hasColumn('proforma_invoices', 'customer_vat')) {
                    $table->dropColumn('customer_vat');
                }
                if (Schema::hasColumn('proforma_invoices', 'vat_rate')) {
                    $table->dropColumn('vat_rate');
                }
            });
        }

        if (Schema::hasTable('recurring_invoices')) {
            Schema::table('recurring_invoices', function (Blueprint $table) {
                if (Schema::hasColumn('recurring_invoices', 'customer_vat')) {
                    $table->dropColumn('customer_vat');
                }
                if (Schema::hasColumn('recurring_invoices', 'vat_rate')) {
                    $table->dropColumn('vat_rate');
                }
            });
        }
    }
};
