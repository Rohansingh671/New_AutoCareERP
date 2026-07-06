<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('is_late')->default(false)->after('status');
            $table->integer('late_minutes')->default(0)->after('is_late');
            $table->integer('overtime_minutes')->default(0)->after('late_minutes');
            $table->integer('total_break_minutes')->default(0)->after('overtime_minutes');
            $table->decimal('worked_hours', 5, 2)->nullable()->after('total_break_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'is_late',
                'late_minutes',
                'overtime_minutes',
                'total_break_minutes',
                'worked_hours',
            ]);
        });
    }
};
