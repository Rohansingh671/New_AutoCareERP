<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->string('code', 3);
            $table->string('name');
            $table->string('symbol');
            $table->decimal('exchange_rate', 15, 4);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->string('currency_code', 3)->nullable();
            $table->decimal('exchange_rate', 15, 4)->nullable();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('currency_code', 3)->nullable();
            $table->decimal('exchange_rate', 15, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });

        Schema::dropIfExists('currencies');
    }
};
