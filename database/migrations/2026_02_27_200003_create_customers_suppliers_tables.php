<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('pan_number', 20)->nullable();
            $table->string('vat_number', 20)->nullable();
            $table->enum('type', ['individual', 'business'])->default('individual');
            $table->decimal('credit_limit', 15, 2)->nullable();
            $table->integer('payment_terms_days')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'phone']);
            $table->index(['company_id', 'pan_number']);
            $table->index(['company_id', 'name']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('pan_number', 20)->nullable();
            $table->string('vat_number', 20)->nullable();
            $table->string('contact_person')->nullable();
            $table->integer('payment_terms_days')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'phone']);
            $table->index(['company_id', 'pan_number']);
            $table->index(['company_id', 'name']);
        });

        // Add foreign keys to bills and purchases
        Schema::table('bills', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('company_id')->constrained('customers')->nullOnDelete();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('company_id')->constrained('suppliers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
    }
};
