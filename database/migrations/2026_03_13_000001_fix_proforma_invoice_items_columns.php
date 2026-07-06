<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('proforma_invoice_items', 'tax_rate') && !Schema::hasColumn('proforma_invoice_items', 'tax_percent')) {
                $table->renameColumn('tax_rate', 'tax_percent');
            }
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('proforma_invoice_items', 'amount')) {
                $table->decimal('amount', 15, 2)->default(0)->after('tax_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('proforma_invoice_items', 'amount')) {
                $table->dropColumn('amount');
            }
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('proforma_invoice_items', 'tax_percent') && !Schema::hasColumn('proforma_invoice_items', 'tax_rate')) {
                $table->renameColumn('tax_percent', 'tax_rate');
            }
        });
    }
};
