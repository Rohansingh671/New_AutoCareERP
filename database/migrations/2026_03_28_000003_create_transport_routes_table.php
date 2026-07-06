<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->onDelete('set null');
            
            $table->string('route_name');
            $table->string('route_code')->nullable();
            $table->enum('route_type', ['morning_pickup', 'evening_drop', 'both'])->default('both');
            
            $table->integer('estimated_duration_minutes')->nullable();
            $table->decimal('total_distance_km', 10, 2)->nullable();
            
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->unique(['company_id', 'route_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_routes');
    }
};
