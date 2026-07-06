<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_job_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('job_id')->constrained()->onDelete('cascade');
            $table->string('product_name');
            // NO category_id column at all
            $table->string('category_name')->nullable();
            $table->string('hs_code')->nullable();
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(13);
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
            
            $table->index('job_id');
            // No index for category_id since column doesn't exist
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_job_items');
    }
};