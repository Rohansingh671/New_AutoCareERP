<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoices', 'next_due_date') && !Schema::hasColumn('recurring_invoices', 'next_invoice_date')) {
                $table->renameColumn('next_due_date', 'next_invoice_date');
            }
        });

        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoices', 'remarks') && !Schema::hasColumn('recurring_invoices', 'notes')) {
                $table->renameColumn('remarks', 'notes');
            }
        });

        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoices', 'last_generated_at')) {
                $table->renameColumn('last_generated_at', 'last_generated_date');
            }
        });

        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoices', 'discount') && !Schema::hasColumn('recurring_invoices', 'discount_amount')) {
                $table->renameColumn('discount', 'discount_amount');
            }
        });

        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('recurring_invoices', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0)->after('frequency');
            }
            if (!Schema::hasColumn('recurring_invoices', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 2)->default(0)->after('subtotal');
            }
            if (!Schema::hasColumn('recurring_invoices', 'total_amount')) {
                $table->decimal('total_amount', 15, 2)->default(0)->after('tax_amount');
            }
            if (!Schema::hasColumn('recurring_invoices', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('is_active');
            }
        });

        Schema::table('recurring_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoice_items', 'tax_rate') && !Schema::hasColumn('recurring_invoice_items', 'tax_percent')) {
                $table->renameColumn('tax_rate', 'tax_percent');
            }
        });

        Schema::table('recurring_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('recurring_invoice_items', 'description')) {
                $table->string('description')->nullable()->after('product_name');
            }
            if (Schema::hasColumn('recurring_invoice_items', 'unit_price') && !Schema::hasColumn('recurring_invoice_items', 'rate')) {
                $table->renameColumn('unit_price', 'rate');
            }
        });

        Schema::table('recurring_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('recurring_invoice_items', 'amount')) {
                $table->decimal('amount', 15, 2)->default(0)->after('tax_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recurring_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoice_items', 'amount')) {
                $table->dropColumn('amount');
            }
            if (Schema::hasColumn('recurring_invoice_items', 'description')) {
                $table->dropColumn('description');
            }
        });

        Schema::table('recurring_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoice_items', 'rate') && !Schema::hasColumn('recurring_invoice_items', 'unit_price')) {
                $table->renameColumn('rate', 'unit_price');
            }
            if (Schema::hasColumn('recurring_invoice_items', 'tax_percent') && !Schema::hasColumn('recurring_invoice_items', 'tax_rate')) {
                $table->renameColumn('tax_percent', 'tax_rate');
            }
        });

        Schema::table('recurring_invoices', function (Blueprint $table) {
            $drops = array_filter([
                Schema::hasColumn('recurring_invoices', 'subtotal') ? 'subtotal' : null,
                Schema::hasColumn('recurring_invoices', 'tax_amount') ? 'tax_amount' : null,
                Schema::hasColumn('recurring_invoices', 'total_amount') ? 'total_amount' : null,
                Schema::hasColumn('recurring_invoices', 'created_by') ? 'created_by' : null,
            ]);
            if ($drops) {
                $table->dropColumn($drops);
            }
        });

        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_invoices', 'discount_amount') && !Schema::hasColumn('recurring_invoices', 'discount')) {
                $table->renameColumn('discount_amount', 'discount');
            }
            if (Schema::hasColumn('recurring_invoices', 'last_generated_date')) {
                $table->renameColumn('last_generated_date', 'last_generated_at');
            }
            if (Schema::hasColumn('recurring_invoices', 'notes') && !Schema::hasColumn('recurring_invoices', 'remarks')) {
                $table->renameColumn('notes', 'remarks');
            }
            if (Schema::hasColumn('recurring_invoices', 'next_invoice_date') && !Schema::hasColumn('recurring_invoices', 'next_due_date')) {
                $table->renameColumn('next_invoice_date', 'next_due_date');
            }
        });
    }
};
