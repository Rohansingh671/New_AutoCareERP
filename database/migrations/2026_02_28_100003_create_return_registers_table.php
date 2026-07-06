<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('return_registers')) {
            Schema::create('return_registers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->enum('type', ['sales_return', 'purchase_return']);
                $table->date('date');
                $table->string('original_document_number');
                $table->unsignedBigInteger('original_document_id')->nullable();
                $table->foreignId('credit_note_id')->nullable()->constrained('credit_notes')->onDelete('set null');
                $table->foreignId('debit_note_id')->nullable()->constrained('debit_notes')->onDelete('set null');
                $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('set null');
                $table->string('product_name');
                $table->decimal('quantity', 10, 2);
                $table->decimal('unit_price', 15, 2);
                $table->decimal('total_amount', 15, 2);
                $table->text('reason')->nullable();
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
            });
        } else {
            // Table exists from old migration but may be missing foreign keys
            Schema::table('return_registers', function (Blueprint $table) {
                if (!Schema::hasColumn('return_registers', 'credit_note_id')) {
                    $table->foreignId('credit_note_id')->nullable()->after('original_document_id')->constrained('credit_notes')->onDelete('set null');
                } else {
                    // Column exists but FK may be missing — add FK only
                    try {
                        $table->foreign('credit_note_id')->references('id')->on('credit_notes')->onDelete('set null');
                    } catch (\Exception $e) {
                        // FK already exists, skip
                    }
                }

                if (!Schema::hasColumn('return_registers', 'debit_note_id')) {
                    $table->foreignId('debit_note_id')->nullable()->after('credit_note_id')->constrained('debit_notes')->onDelete('set null');
                } else {
                    try {
                        $table->foreign('debit_note_id')->references('id')->on('debit_notes')->onDelete('set null');
                    } catch (\Exception $e) {
                        // FK already exists, skip
                    }
                }

                if (!Schema::hasColumn('return_registers', 'product_id')) {
                    $table->foreignId('product_id')->nullable()->after('debit_note_id')->constrained('products')->onDelete('set null');
                } else {
                    try {
                        $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
                    } catch (\Exception $e) {
                        // FK already exists, skip
                    }
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('return_registers');
    }
};
