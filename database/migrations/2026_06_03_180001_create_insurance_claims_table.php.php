<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('insurance_claims', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('bill_id')->nullable();
            $table->unsignedBigInteger('bill_item_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            
            // Claim identifiers
            $table->string('claim_number')->unique();
            $table->date('claim_date');
            $table->date('accident_date');
            
            // Customer info
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            
            // Product info
            $table->string('product_name')->nullable();
            $table->string('workshop_name');
            
            // Financial details
            $table->decimal('estimated_amount', 15, 2);
            $table->decimal('approved_amount', 15, 2)->nullable();
            
            // Status
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            
            // Descriptions
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            
            // Documents
            $table->string('insurance_policy')->nullable();
            $table->string('claim_form')->nullable();
            $table->string('fir_copy')->nullable();
            $table->json('accident_photos')->nullable();
            $table->string('survey_report')->nullable();
            $table->string('repair_bill')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('company_id');
            $table->index('claim_number');
            $table->index('status');
            $table->index('accident_date');
            $table->index('claim_date');
            
            // Foreign keys
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('bill_id')->references('id')->on('bills')->onDelete('set null');
            $table->foreign('bill_item_id')->references('id')->on('bill_items')->onDelete('set null');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('insurance_claims');
    }
};