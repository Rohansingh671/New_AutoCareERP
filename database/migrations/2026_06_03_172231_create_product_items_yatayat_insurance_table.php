<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_items_yatayat_insurance', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('product_id');
            $table->string('product_sku')->nullable();
            
            // Yatayat Registration fields
            $table->boolean('has_yatayat_registration')->default(false);
            $table->string('temporary_number')->nullable();
            $table->date('temporary_number_date')->nullable();
            $table->date('temporary_expiry_date')->nullable();
            $table->string('private_number')->nullable();
            $table->string('public_number')->nullable();
            $table->date('registration_date')->nullable();
            $table->string('registration_office')->nullable();
            $table->string('bluebook_number')->nullable();
            $table->enum('tax_payment_status', ['paid', 'unpaid', 'exempt'])->nullable();
            $table->date('renewal_date')->nullable();
            $table->date('fitness_date')->nullable();
            $table->text('route_permit_details')->nullable();
            
            // Yatayat Documents
            $table->string('bluebook_copy')->nullable();
            $table->string('tax_receipt')->nullable();
            $table->string('registration_certificate')->nullable();
            $table->string('route_permit_copy')->nullable();
            $table->string('number_plate_photo')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('company_id');
            $table->index('product_id');
            $table->index('product_sku');
            $table->index('has_yatayat_registration');
            
            // Foreign key constraints
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('product_items_yatayat_insurance');
    }
};