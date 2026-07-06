<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->json('claimed_components')->nullable()->after('serial_number');
        });
    }

    public function down()
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->dropColumn([
                'claimed_components'
            ]);
        });
    }
};