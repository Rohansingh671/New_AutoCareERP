<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_items_yatayat_insurance', function (Blueprint $table) {
            if (Schema::hasColumn('product_items_yatayat_insurance', 'public_number')) {
                $table->dropColumn('public_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_items_yatayat_insurance', function (Blueprint $table) {
            if (!Schema::hasColumn('product_items_yatayat_insurance', 'public_number')) {
                $table->string('public_number')->nullable()->after('private_number');
            }
        });
    }
};