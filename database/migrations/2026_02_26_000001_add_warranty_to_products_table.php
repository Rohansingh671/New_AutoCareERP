<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('has_warranty')->default(false)->after('is_active');
            $table->integer('warranty_duration')->nullable()->after('has_warranty'); // in months
            $table->enum('warranty_type', ['manufacturer', 'seller', 'extended'])->nullable()->after('warranty_duration');
            $table->text('warranty_terms')->nullable()->after('warranty_type');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['has_warranty', 'warranty_duration', 'warranty_type', 'warranty_terms']);
        });
    }
};
