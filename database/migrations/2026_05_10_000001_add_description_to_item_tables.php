<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->text('description')->nullable()->after('product_name');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->text('description')->nullable()->after('product_name');
        });
    }

    public function down(): void
    {
        Schema::table('bill_items', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
