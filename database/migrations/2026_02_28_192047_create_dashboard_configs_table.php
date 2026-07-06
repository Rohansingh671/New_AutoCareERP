<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name')->default('My Dashboard');
            $table->string('template')->nullable(); // preset template slug
            $table->boolean('is_active')->default(true);
            $table->json('widgets'); // array of widget configs with positions
            $table->json('layout')->nullable(); // grid layout config
            $table->timestamps();

            $table->index(['user_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_configs');
    }
};
