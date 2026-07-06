<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Roles table
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('name');
            $table->string('slug')->index();
            $table->string('description')->nullable();
            $table->boolean('is_predefined')->default(false);
            $table->boolean('is_owner')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'slug']);
        });

        // Permissions table
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module');         // e.g. 'bills', 'products', 'employees'
            $table->string('action');          // e.g. 'view', 'create', 'edit', 'delete'
            $table->string('slug')->unique();  // e.g. 'bills.view', 'bills.create'
            $table->string('label');           // e.g. 'View Bills'
            $table->string('group');           // e.g. 'Sales', 'Inventory', 'HR'
            $table->timestamps();
        });

        // Role-Permission pivot
        Schema::create('role_permission', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->onDelete('cascade');
            $table->foreignId('permission_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['role_id', 'permission_id']);
        });

        // Add role_id to users table
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable()->after('company_id');
            $table->unsignedBigInteger('created_by')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role_id', 'created_by', 'is_active']);
        });

        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
