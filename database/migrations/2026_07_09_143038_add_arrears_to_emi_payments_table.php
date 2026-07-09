<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emi_payments', function (Blueprint $table) {
            $table->decimal('arrears_amount', 14, 2)->default(0)->after('emi_amount');
            $table->decimal('overdue_interest_amount', 14, 2)->default(0)->after('arrears_amount');
            $table->decimal('carried_forward_amount', 14, 2)->default(0)->after('penalty_amount');
            $table->decimal('carried_forward_interest', 14, 2)->default(0)->after('carried_forward_amount');
        });
    }

    public function down(): void
    {
        Schema::table('emi_payments', function (Blueprint $table) {
            $table->dropColumn([
                'arrears_amount',
                'overdue_interest_amount',
                'carried_forward_amount',
                'carried_forward_interest',
            ]);
        });
    }
};