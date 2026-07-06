<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'permanent_address')) {
                $table->text('permanent_address')->nullable()->after('address');
            }
            if (!Schema::hasColumn('customers', 'present_address')) {
                $table->text('present_address')->nullable()->after('permanent_address');
            }
            if (!Schema::hasColumn('customers', 'alternate_contact_number')) {
                $table->string('alternate_contact_number', 20)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('customers', 'citizenship_number')) {
                $table->string('citizenship_number', 50)->nullable()->after('tax_number');
            }
            if (!Schema::hasColumn('customers', 'citizenship_issued_date')) {
                $table->date('citizenship_issued_date')->nullable()->after('citizenship_number');
            }
            if (!Schema::hasColumn('customers', 'citizenship_issued_location')) {
                $table->string('citizenship_issued_location')->nullable()->after('citizenship_issued_date');
            }
            if (!Schema::hasColumn('customers', 'father_name')) {
                $table->string('father_name')->nullable()->after('citizenship_issued_location');
            }
            if (!Schema::hasColumn('customers', 'grandfather_name')) {
                $table->string('grandfather_name')->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('customers', 'spouse_name')) {
                $table->string('spouse_name')->nullable()->after('grandfather_name');
            }
            if (!Schema::hasColumn('customers', 'firm_name')) {
                $table->string('firm_name')->nullable()->after('spouse_name');
            }
        });

        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'customer_permanent_address')) {
                $table->text('customer_permanent_address')->nullable()->after('customer_address');
            }
            if (!Schema::hasColumn('bills', 'customer_present_address')) {
                $table->text('customer_present_address')->nullable()->after('customer_permanent_address');
            }
            if (!Schema::hasColumn('bills', 'customer_alternate_contact_number')) {
                $table->string('customer_alternate_contact_number', 20)->nullable()->after('customer_phone');
            }
            if (!Schema::hasColumn('bills', 'customer_citizenship_number')) {
                $table->string('customer_citizenship_number', 50)->nullable()->after('customer_tax_number');
            }
            if (!Schema::hasColumn('bills', 'customer_citizenship_issued_date')) {
                $table->date('customer_citizenship_issued_date')->nullable()->after('customer_citizenship_number');
            }
            if (!Schema::hasColumn('bills', 'customer_citizenship_issued_location')) {
                $table->string('customer_citizenship_issued_location')->nullable()->after('customer_citizenship_issued_date');
            }
            if (!Schema::hasColumn('bills', 'customer_father_name')) {
                $table->string('customer_father_name')->nullable()->after('customer_citizenship_issued_location');
            }
            if (!Schema::hasColumn('bills', 'customer_grandfather_name')) {
                $table->string('customer_grandfather_name')->nullable()->after('customer_father_name');
            }
            if (!Schema::hasColumn('bills', 'customer_spouse_name')) {
                $table->string('customer_spouse_name')->nullable()->after('customer_grandfather_name');
            }
            if (!Schema::hasColumn('bills', 'customer_firm_name')) {
                $table->string('customer_firm_name')->nullable()->after('customer_spouse_name');
            }
            if (!Schema::hasColumn('bills', 'payment_facility')) {
                $table->string('payment_facility', 20)->default('cash')->after('payment_status');
            }
            if (!Schema::hasColumn('bills', 'down_payment_amount')) {
                $table->decimal('down_payment_amount', 12, 2)->default(0)->after('payment_facility');
            }
            if (!Schema::hasColumn('bills', 'finance_amount')) {
                $table->decimal('finance_amount', 12, 2)->default(0)->after('down_payment_amount');
            }
            if (!Schema::hasColumn('bills', 'financed_by')) {
                $table->string('financed_by')->nullable()->after('finance_amount');
            }
            if (!Schema::hasColumn('bills', 'finance_interest_rate')) {
                $table->decimal('finance_interest_rate', 6, 2)->nullable()->after('financed_by');
            }
            if (!Schema::hasColumn('bills', 'finance_period_months')) {
                $table->integer('finance_period_months')->nullable()->after('finance_interest_rate');
            }
            if (!Schema::hasColumn('bills', 'monthly_installment')) {
                $table->decimal('monthly_installment', 12, 2)->nullable()->after('finance_period_months');
            }
            if (!Schema::hasColumn('bills', 'remaining_due_amount')) {
                $table->decimal('remaining_due_amount', 12, 2)->default(0)->after('monthly_installment');
            }
            if (!Schema::hasColumn('bills', 'payment_method_1')) {
                $table->string('payment_method_1', 30)->nullable()->after('remaining_due_amount');
            }
            if (!Schema::hasColumn('bills', 'payment_method_2')) {
                $table->string('payment_method_2', 30)->nullable()->after('payment_method_1');
            }
            if (!Schema::hasColumn('bills', 'payment_method_3')) {
                $table->string('payment_method_3', 30)->nullable()->after('payment_method_2');
            }
        });

        Schema::table('quotations', function (Blueprint $table) {
            if (!Schema::hasColumn('quotations', 'customer_permanent_address')) {
                $table->text('customer_permanent_address')->nullable()->after('customer_address');
            }
            if (!Schema::hasColumn('quotations', 'customer_present_address')) {
                $table->text('customer_present_address')->nullable()->after('customer_permanent_address');
            }
            if (!Schema::hasColumn('quotations', 'customer_alternate_contact_number')) {
                $table->string('customer_alternate_contact_number', 20)->nullable()->after('customer_phone');
            }
            if (!Schema::hasColumn('quotations', 'customer_citizenship_number')) {
                $table->string('customer_citizenship_number', 50)->nullable()->after('customer_vat');
            }
            if (!Schema::hasColumn('quotations', 'customer_citizenship_issued_date')) {
                $table->date('customer_citizenship_issued_date')->nullable()->after('customer_citizenship_number');
            }
            if (!Schema::hasColumn('quotations', 'customer_citizenship_issued_location')) {
                $table->string('customer_citizenship_issued_location')->nullable()->after('customer_citizenship_issued_date');
            }
            if (!Schema::hasColumn('quotations', 'customer_father_name')) {
                $table->string('customer_father_name')->nullable()->after('customer_citizenship_issued_location');
            }
            if (!Schema::hasColumn('quotations', 'customer_grandfather_name')) {
                $table->string('customer_grandfather_name')->nullable()->after('customer_father_name');
            }
            if (!Schema::hasColumn('quotations', 'customer_spouse_name')) {
                $table->string('customer_spouse_name')->nullable()->after('customer_grandfather_name');
            }
            if (!Schema::hasColumn('quotations', 'customer_firm_name')) {
                $table->string('customer_firm_name')->nullable()->after('customer_spouse_name');
            }
            if (!Schema::hasColumn('quotations', 'payment_facility')) {
                $table->string('payment_facility', 20)->default('cash')->after('status');
            }
            if (!Schema::hasColumn('quotations', 'down_payment_amount')) {
                $table->decimal('down_payment_amount', 12, 2)->default(0)->after('payment_facility');
            }
            if (!Schema::hasColumn('quotations', 'finance_amount')) {
                $table->decimal('finance_amount', 12, 2)->default(0)->after('down_payment_amount');
            }
            if (!Schema::hasColumn('quotations', 'financed_by')) {
                $table->string('financed_by')->nullable()->after('finance_amount');
            }
            if (!Schema::hasColumn('quotations', 'finance_interest_rate')) {
                $table->decimal('finance_interest_rate', 6, 2)->nullable()->after('financed_by');
            }
            if (!Schema::hasColumn('quotations', 'finance_period_months')) {
                $table->integer('finance_period_months')->nullable()->after('finance_interest_rate');
            }
            if (!Schema::hasColumn('quotations', 'monthly_installment')) {
                $table->decimal('monthly_installment', 12, 2)->nullable()->after('finance_period_months');
            }
            if (!Schema::hasColumn('quotations', 'remaining_due_amount')) {
                $table->decimal('remaining_due_amount', 12, 2)->default(0)->after('monthly_installment');
            }
            if (!Schema::hasColumn('quotations', 'payment_method_1')) {
                $table->string('payment_method_1', 30)->nullable()->after('remaining_due_amount');
            }
            if (!Schema::hasColumn('quotations', 'payment_method_2')) {
                $table->string('payment_method_2', 30)->nullable()->after('payment_method_1');
            }
            if (!Schema::hasColumn('quotations', 'payment_method_3')) {
                $table->string('payment_method_3', 30)->nullable()->after('payment_method_2');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $this->dropIfExists($table, 'quotations', [
                'customer_permanent_address',
                'customer_present_address',
                'customer_alternate_contact_number',
                'customer_citizenship_number',
                'customer_citizenship_issued_date',
                'customer_citizenship_issued_location',
                'customer_father_name',
                'customer_grandfather_name',
                'customer_spouse_name',
                'customer_firm_name',
                'payment_facility',
                'down_payment_amount',
                'finance_amount',
                'financed_by',
                'finance_interest_rate',
                'finance_period_months',
                'monthly_installment',
                'remaining_due_amount',
                'payment_method_1',
                'payment_method_2',
                'payment_method_3',
            ]);
        });

        Schema::table('bills', function (Blueprint $table) {
            $this->dropIfExists($table, 'bills', [
                'customer_permanent_address',
                'customer_present_address',
                'customer_alternate_contact_number',
                'customer_citizenship_number',
                'customer_citizenship_issued_date',
                'customer_citizenship_issued_location',
                'customer_father_name',
                'customer_grandfather_name',
                'customer_spouse_name',
                'customer_firm_name',
                'payment_facility',
                'down_payment_amount',
                'finance_amount',
                'financed_by',
                'finance_interest_rate',
                'finance_period_months',
                'monthly_installment',
                'remaining_due_amount',
                'payment_method_1',
                'payment_method_2',
                'payment_method_3',
            ]);
        });

        Schema::table('customers', function (Blueprint $table) {
            $this->dropIfExists($table, 'customers', [
                'permanent_address',
                'present_address',
                'alternate_contact_number',
                'citizenship_number',
                'citizenship_issued_date',
                'citizenship_issued_location',
                'father_name',
                'grandfather_name',
                'spouse_name',
                'firm_name',
            ]);
        });
    }

    private function dropIfExists(Blueprint $table, string $tableName, array $columns): void
    {
        foreach ($columns as $column) {
            if (Schema::hasColumn($tableName, $column)) {
                $table->dropColumn($column);
            }
        }
    }
};
