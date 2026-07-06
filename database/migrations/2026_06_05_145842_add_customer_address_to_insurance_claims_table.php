<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('insurance_claims', function (Blueprint $table) {
            // Add customer_address if it doesn't exist
            if (!Schema::hasColumn('insurance_claims', 'customer_address')) {
                $table->text('customer_address')->nullable()->after('customer_email');
            }
        });
    }

    public function down()
    {
        Schema::table('insurance_claims', function (Blueprint $table) {
            if (Schema::hasColumn('insurance_claims', 'customer_address')) {
                $table->dropColumn('customer_address');
            }
        });
    }
};