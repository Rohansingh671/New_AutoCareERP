<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            // Check if column doesn't exist before adding
            if (!Schema::hasColumn('warranty_claims', 'component_number')) {
                $table->string('component_number', 100)->nullable()->after('serial_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            // Drop column if exists
            if (Schema::hasColumn('warranty_claims', 'component_number')) {
                $table->dropColumn('component_number');
            }
        });
    }
};