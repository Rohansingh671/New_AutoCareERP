<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proforma_invoices', function (Blueprint $table) {
            // Rename 'date' to 'issue_date' to match model/controller expectations
            if (Schema::hasColumn('proforma_invoices', 'date') && !Schema::hasColumn('proforma_invoices', 'issue_date')) {
                $table->renameColumn('date', 'issue_date');
            }
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            // Add missing columns that model/controller expect
            if (!Schema::hasColumn('proforma_invoices', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0)->after('valid_until');
            }
            if (!Schema::hasColumn('proforma_invoices', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('subtotal');
            }
            if (!Schema::hasColumn('proforma_invoices', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('proforma_invoices', 'total_amount')) {
                $table->decimal('total_amount', 15, 2)->default(0)->after('tax_amount');
            }
            if (!Schema::hasColumn('proforma_invoices', 'notes')) {
                $table->text('notes')->nullable()->after('total_amount');
            }
            if (!Schema::hasColumn('proforma_invoices', 'terms')) {
                $table->text('terms')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('proforma_invoices', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('converted_bill_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('proforma_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('proforma_invoices', 'issue_date') && !Schema::hasColumn('proforma_invoices', 'date')) {
                $table->renameColumn('issue_date', 'date');
            }
            $table->dropColumn(array_filter([
                Schema::hasColumn('proforma_invoices', 'subtotal') ? 'subtotal' : null,
                Schema::hasColumn('proforma_invoices', 'discount_amount') ? 'discount_amount' : null,
                Schema::hasColumn('proforma_invoices', 'tax_amount') ? 'tax_amount' : null,
                Schema::hasColumn('proforma_invoices', 'total_amount') ? 'total_amount' : null,
                Schema::hasColumn('proforma_invoices', 'notes') ? 'notes' : null,
                Schema::hasColumn('proforma_invoices', 'terms') ? 'terms' : null,
                Schema::hasColumn('proforma_invoices', 'created_by') ? 'created_by' : null,
            ]));
        });
    }
};
