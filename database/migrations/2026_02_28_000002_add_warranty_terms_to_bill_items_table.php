<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->text('warranty_terms')->nullable()->after('serial_number');
        });
    }

    public function down(): void 
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->dropColumn('warranty_terms');
        });
    }
};
