<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->string('proforma_number');
            $table->string('customer_name');
            $table->text('customer_address')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('customer_pan')->nullable();
            $table->date('date');
            $table->date('valid_until')->nullable();
            $table->decimal('discount', 15, 2)->default(0);
            $table->enum('discount_type', ['amount', 'percentage'])->default('amount');
            $table->text('remarks')->nullable();
            $table->enum('status', ['draft', 'sent', 'accepted', 'rejected', 'converted'])->default('draft');
            $table->foreignId('converted_bill_id')->nullable()->constrained('bills')->onDelete('set null');
            $table->string('fiscal_year')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'proforma_number']);
        });

        Schema::create('proforma_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proforma_invoice_id')->constrained('proforma_invoices')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('set null');
            $table->string('description');
            $table->integer('quantity');
            $table->string('unit')->nullable();
            $table->decimal('rate', 15, 2);
            $table->decimal('tax_rate', 5, 2)->default(13);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_invoice_items');
        Schema::dropIfExists('proforma_invoices');
    }
};
