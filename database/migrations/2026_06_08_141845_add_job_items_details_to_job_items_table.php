<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Check if table already exists before creating
        if (!Schema::hasTable('job_items')) {
            Schema::create('job_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->onDelete('cascade');
                $table->foreignId('job_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_id')->nullable()->constrained()->onDelete('set null');
                
                $table->string('product_name');
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('category_name')->nullable();
                $table->string('hs_code')->nullable();
                $table->text('description')->nullable();
                
                $table->decimal('quantity', 10, 2)->default(1);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(13);
                $table->decimal('total', 15, 2)->default(0);
                
                $table->string('serial_number')->nullable();
                
                $table->timestamps();
                $table->softDeletes();
                
                $table->index('job_id');
                $table->index('product_id');
                $table->index('category_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_items');
    }
};