<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'payment_amount_1')) {
                $table->decimal('payment_amount_1', 12, 2)->nullable()->after('payment_method_1');
            }
            if (!Schema::hasColumn('bills', 'payment_amount_2')) {
                $table->decimal('payment_amount_2', 12, 2)->nullable()->after('payment_method_2');
            }
            if (!Schema::hasColumn('bills', 'payment_amount_3')) {
                $table->decimal('payment_amount_3', 12, 2)->nullable()->after('payment_method_3');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'payment_amount_1')) {
                $table->dropColumn('payment_amount_1');
            }
            if (Schema::hasColumn('bills', 'payment_amount_2')) {
                $table->dropColumn('payment_amount_2');
            }
            if (Schema::hasColumn('bills', 'payment_amount_3')) {
                $table->dropColumn('payment_amount_3');
            }
        });
    }
};
