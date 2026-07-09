<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emi_payments', function (Blueprint $table) {
            $table->decimal('arrears_penalty_amount', 14, 2)
                ->default(0)
                ->after('arrears_amount');
            $table->decimal('carried_forward_penalty', 14, 2)
                ->default(0)
                ->after('carried_forward_amount');
        });
    }

    public function down(): void
    {
        Schema::table('emi_payments', function (Blueprint $table) {
            $table->dropColumn([
                'arrears_penalty_amount',
                'carried_forward_penalty',
            ]);
        });
    }
};