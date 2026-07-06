<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->json('password_policy')->nullable();
            $table->integer('auto_logout_minutes')->default(30);
            $table->enum('backup_frequency', ['daily', 'weekly', 'biweekly', 'monthly'])->default('daily');
            $table->integer('backup_retention_days')->default(30);
            $table->boolean('onboarding_complete')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'password_policy',
                'auto_logout_minutes',
                'backup_frequency',
                'backup_retention_days',
                'onboarding_complete',
            ]);
        });
    }
};
