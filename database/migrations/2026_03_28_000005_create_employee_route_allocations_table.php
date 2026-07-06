<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_route_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('route_id')->constrained('transport_routes')->onDelete('cascade');
            $table->foreignId('stop_id')->nullable()->constrained('route_stops')->onDelete('set null');
            
            $table->enum('allocation_type', ['pickup', 'drop', 'both'])->default('both');
            
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable()->comment('Null means ongoing');
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // An employee can only have one active allocation per route type
            $table->unique(['employee_id', 'route_id', 'allocation_type', 'is_active'], 'emp_route_alloc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_route_allocations');
    }
};
