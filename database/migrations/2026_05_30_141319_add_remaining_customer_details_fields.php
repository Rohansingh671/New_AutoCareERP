<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {

            // ========== NEW ADDRESS DETAILS ==========
            if (!Schema::hasColumn('customers', 'province')) {
                $table->string('province', 100)->nullable()->after('present_address');
            }
            if (!Schema::hasColumn('customers', 'district')) {
                $table->string('district', 100)->nullable()->after('province');
            }
            if (!Schema::hasColumn('customers', 'municipality')) {
                $table->string('municipality', 100)->nullable()->after('district');
            }
            if (!Schema::hasColumn('customers', 'ward')) {
                $table->integer('ward')->nullable()->after('municipality');
            }

            // ========== CUSTOMER EXTRA DETAILS ==========
            if (!Schema::hasColumn('customers', 'customer_id')) {
                $table->string('customer_id')->unique()->nullable()->after('id');
            }
            if (!Schema::hasColumn('customers', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('firm_name');
            }
            if (!Schema::hasColumn('customers', 'gender')) {
                $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('customers', 'occupation')) {
                $table->string('occupation')->nullable()->after('ward');
            }
            if (!Schema::hasColumn('customers', 'monthly_income')) {
                $table->decimal('monthly_income', 15, 2)->nullable()->after('occupation');
            }
            if (!Schema::hasColumn('customers', 'business_details')) {
                $table->text('business_details')->nullable()->after('monthly_income');
            }
            if (!Schema::hasColumn('customers', 'passport_number')) {
                $table->string('passport_number', 50)->nullable()->after('citizenship_issued_location');
            }

            // ========== GUARANTOR ==========
            if (!Schema::hasColumn('customers', 'guarantor_name')) {
                $table->string('guarantor_name')->nullable()->after('firm_name');
            }
            if (!Schema::hasColumn('customers', 'guarantor_phone')) {
                $table->string('guarantor_phone')->nullable()->after('guarantor_name');
            }
            if (!Schema::hasColumn('customers', 'guarantor_address')) {
                $table->text('guarantor_address')->nullable()->after('guarantor_phone');
            }
            if (!Schema::hasColumn('customers', 'guarantor_citizenship')) {
                $table->string('guarantor_citizenship')->nullable()->after('guarantor_address');
            }
            if (!Schema::hasColumn('customers', 'guarantor_relation')) {
                $table->string('guarantor_relation')->nullable()->after('guarantor_citizenship');
            }
            if (!Schema::hasColumn('customers', 'guarantor_occupation')) {
                $table->string('guarantor_occupation')->nullable()->after('guarantor_relation');
            }

            // ========== DOCUMENTS ==========
            if (!Schema::hasColumn('customers', 'customer_photo')) {
                $table->string('customer_photo')->nullable();
            }
            if (!Schema::hasColumn('customers', 'citizenship_front')) {
                $table->string('citizenship_front')->nullable();
            }
            if (!Schema::hasColumn('customers', 'citizenship_back')) {
                $table->string('citizenship_back')->nullable();
            }
            if (!Schema::hasColumn('customers', 'license_copy')) {
                $table->string('license_copy')->nullable();
            }
            if (!Schema::hasColumn('customers', 'pan_copy')) {
                $table->string('pan_copy')->nullable();
            }
            if (!Schema::hasColumn('customers', 'passport_photo')) {
                $table->string('passport_photo')->nullable();
            }
            if (!Schema::hasColumn('customers', 'agreement_papers')) {
                $table->string('agreement_papers')->nullable();
            }
            if (!Schema::hasColumn('customers', 'finance_documents')) {
                $table->string('finance_documents')->nullable();
            }
            if (!Schema::hasColumn('customers', 'cheque_copy')) {
                $table->string('cheque_copy')->nullable();
            }
            if (!Schema::hasColumn('customers', 'land_documents')) {
                $table->string('land_documents')->nullable();
            }
            if (!Schema::hasColumn('customers', 'electricity_bill')) {
                $table->string('electricity_bill')->nullable();
            }
            if (!Schema::hasColumn('customers', 'billbook_copy')) {
                $table->string('billbook_copy')->nullable();
            }
            if (!Schema::hasColumn('customers', 'jachpass_copy')) {
                $table->string('jachpass_copy')->nullable();
            }
            if (!Schema::hasColumn('customers', 'insurance_copy')) {
                $table->string('insurance_copy')->nullable();
            }
            if (!Schema::hasColumn('customers', 'other_documents')) {
                $table->json('other_documents')->nullable();
            }

            // ========== GUARANTOR DOC ==========
            if (!Schema::hasColumn('customers', 'guarantor_citizenship_front')) {
                $table->string('guarantor_citizenship_front')->nullable();
            }
            if (!Schema::hasColumn('customers', 'guarantor_citizenship_back')) {
                $table->string('guarantor_citizenship_back')->nullable();
            }
            if (!Schema::hasColumn('customers', 'guarantor_photo')) {
                $table->string('guarantor_photo')->nullable();
            }

            // ========== STATUS ==========
            if (!Schema::hasColumn('customers', 'customer_status')) {
                $table->enum('customer_status', ['active', 'closed', 'blacklisted', 'pending_verification'])
                      ->default('active');
            }
            if (!Schema::hasColumn('customers', 'status_notes')) {
                $table->text('status_notes')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Optional rollback (you can keep empty for safety)
    }
};