<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_stock_transfers')) {
            Schema::create('category_stock_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->string('transfer_number');
                $table->foreignId('major_category_id')->constrained('product_categories')->onDelete('cascade');
                $table->foreignId('from_category_id')->constrained('product_categories')->onDelete('cascade');
                $table->foreignId('to_category_id')->constrained('product_categories')->onDelete('cascade');
                $table->foreignId('from_location_id')->constrained('locations')->onDelete('cascade');
                $table->foreignId('to_location_id')->constrained('locations')->onDelete('cascade');
                $table->date('transfer_date');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('category_stock_transfer_items')) {
            Schema::create('category_stock_transfer_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_stock_transfer_id')
                    ->constrained('category_stock_transfers')
                    ->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('batch_id')->nullable()->constrained('product_batches')->onDelete('set null');
                $table->integer('quantity');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('category_stock_adjustments')) {
            Schema::create('category_stock_adjustments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->string('adjustment_number');
                $table->foreignId('category_id')->constrained('product_categories')->onDelete('cascade');
                $table->foreignId('location_id')->constrained('locations')->onDelete('cascade');
                $table->date('adjustment_date');
                $table->enum('type', ['increase', 'decrease', 'write_off', 'stock_take']);
                $table->text('reason');
                $table->string('reference')->nullable();
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('category_stock_adjustment_items')) {
            Schema::create('category_stock_adjustment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_stock_adjustment_id')
                    ->constrained('category_stock_adjustments', 'id', 'csai_csa_id_fk')
                    ->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('batch_id')->nullable()->constrained('product_batches')->onDelete('set null');
                $table->integer('current_quantity');
                $table->integer('adjusted_quantity');
                $table->integer('difference');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_stock_adjustment_items');
        Schema::dropIfExists('category_stock_adjustments');
        Schema::dropIfExists('category_stock_transfer_items');
        Schema::dropIfExists('category_stock_transfers');
    }
};
