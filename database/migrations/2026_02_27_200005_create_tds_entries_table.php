<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tds_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->enum('tds_type', ['salary', 'rent', 'professional_fee', 'contract', 'interest', 'dividend', 'other']);
            $table->string('section', 20)->nullable();
            $table->decimal('rate', 5, 2);
            $table->string('payee_name');
            $table->string('payee_pan', 20);
            $table->decimal('payment_amount', 15, 2);
            $table->decimal('tds_amount', 15, 2);
            $table->date('payment_date');
            $table->date('deposit_date')->nullable();
            $table->string('deposit_reference')->nullable();
            $table->string('bank_voucher_number')->nullable();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('fiscal_year', 10);
            $table->integer('month');
            $table->enum('status', ['deducted', 'deposited'])->default('deducted');
            $table->timestamps();

            $table->index(['company_id', 'fiscal_year']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'tds_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tds_entries');
    }
};
