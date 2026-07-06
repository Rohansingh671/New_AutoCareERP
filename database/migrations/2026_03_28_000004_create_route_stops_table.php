<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('transport_routes')->onDelete('cascade');
            
            $table->string('stop_name');
            $table->integer('stop_order')->default(1)->comment('Sequence number 1, 2, 3...');
            
            $table->time('pickup_time')->nullable();
            $table->time('drop_time')->nullable();
            
            $table->text('address')->nullable();
            $table->string('landmark')->nullable();
            
            // For future GPS/map integration
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_stops');
    }
};
