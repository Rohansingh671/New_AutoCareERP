<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('url');
            $table->string('username');
            $table->text('password_encrypted');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->unique(['company_id', 'url']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_accesses');
    }
};
