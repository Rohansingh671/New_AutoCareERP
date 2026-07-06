<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emi_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emi_id')->constrained('emis')->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('installment_number'); // 1, 2, 3, ...
            $table->date('due_date'); // Scheduled due date
            $table->date('paid_date')->nullable(); // Actual payment date
            $table->decimal('principal_component', 14, 2)->default(0); // Principal portion
            $table->decimal('interest_component', 14, 2)->default(0); // Interest portion
            $table->decimal('emi_amount', 14, 2); // Scheduled EMI amount
            $table->decimal('paid_amount', 14, 2)->default(0); // Actual amount paid
            $table->decimal('penalty_amount', 14, 2)->default(0); // Late payment penalty
            $table->decimal('outstanding_balance', 14, 2)->default(0); // Balance after this payment
            $table->string('payment_method')->nullable(); // cash, bank_transfer, upi, cheque, etc.
            $table->string('transaction_reference')->nullable();
            $table->enum('status', ['pending', 'paid', 'overdue', 'partially_paid', 'skipped'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['emi_id', 'installment_number']);
            $table->index(['emi_id', 'status']);
            $table->index(['user_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emi_payments');
    }
};
