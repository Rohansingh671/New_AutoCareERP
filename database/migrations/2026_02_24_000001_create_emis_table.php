<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('emi_number')->nullable(); // Auto-generated reference number
            $table->enum('type', ['given', 'taken']); // given = loan given to someone, taken = loan taken from someone
            $table->string('party_name'); // Person/entity name
            $table->string('party_phone')->nullable();
            $table->string('party_email')->nullable();
            $table->string('party_address')->nullable();
            $table->string('loan_purpose')->nullable(); // Purpose of loan
            $table->decimal('principal_amount', 14, 2); // Original loan amount
            $table->decimal('interest_rate', 6, 2)->default(0); // Annual interest rate %
            $table->enum('interest_type', ['flat', 'reducing'])->default('flat');
            $table->integer('tenure_months'); // Total number of months
            $table->decimal('emi_amount', 14, 2); // Monthly EMI amount
            $table->decimal('total_interest', 14, 2)->default(0); // Total interest over tenure
            $table->decimal('total_amount', 14, 2); // Principal + Total Interest
            $table->decimal('total_paid', 14, 2)->default(0); // Total amount paid so far
            $table->decimal('total_remaining', 14, 2)->default(0); // Remaining amount
            $table->integer('paid_installments')->default(0); // Number of installments paid
            $table->integer('remaining_installments')->default(0); // Number of installments remaining
            $table->date('start_date'); // EMI start date
            $table->date('end_date')->nullable(); // Expected end date
            $table->enum('status', ['active', 'completed', 'overdue', 'defaulted', 'cancelled'])->default('active');
            $table->string('collateral')->nullable(); // Collateral/security details
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emis');
    }
};
