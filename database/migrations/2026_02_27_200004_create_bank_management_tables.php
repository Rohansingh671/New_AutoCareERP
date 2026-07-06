<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('bank_name');
            $table->string('branch')->nullable();
            $table->string('account_number');
            $table->enum('account_type', ['savings', 'current', 'fixed_deposit'])->default('savings');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id']);
        });

        Schema::create('payment_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('voucher_number');
            $table->date('date');
            $table->string('payee_name');
            $table->string('payee_type')->nullable();
            $table->unsignedBigInteger('payee_id')->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'cheque', 'esewa', 'khalti', 'other'])->default('cash');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('cheque_number')->nullable();
            $table->date('cheque_date')->nullable();
            $table->decimal('amount', 15, 2);
            $table->text('description');
            $table->string('reference')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->enum('status', ['draft', 'approved', 'void'])->default('draft');
            $table->timestamps();

            $table->unique(['company_id', 'voucher_number']);
            $table->index(['company_id', 'date']);
        });

        Schema::create('receipt_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('voucher_number');
            $table->date('date');
            $table->string('received_from');
            $table->string('payer_type')->nullable();
            $table->unsignedBigInteger('payer_id')->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'cheque', 'esewa', 'khalti', 'other'])->default('cash');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('cheque_number')->nullable();
            $table->date('cheque_date')->nullable();
            $table->decimal('amount', 15, 2);
            $table->text('description');
            $table->string('reference')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->enum('status', ['draft', 'approved', 'void'])->default('draft');
            $table->timestamps();

            $table->unique(['company_id', 'voucher_number']);
            $table->index(['company_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_vouchers');
        Schema::dropIfExists('payment_vouchers');
        Schema::dropIfExists('bank_accounts');
    }
};
