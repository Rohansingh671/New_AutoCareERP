<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('custom_job_items', function (Blueprint $table) {
            // Drop the foreign key constraint first if it exists
            if (Schema::hasColumn('custom_job_items', 'category_id')) {
                // Try to drop foreign key if it exists (the name might vary)
                try {
                    $table->dropForeign(['category_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist, continue
                }
                
                // Then drop the column
                $table->dropColumn('category_id');
            }
        });
    }

    public function down()
    {
        Schema::table('custom_job_items', function (Blueprint $table) {
            // Add back category_id if rolling back
            if (!Schema::hasColumn('custom_job_items', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('product_name');
            }
        });
    }
};