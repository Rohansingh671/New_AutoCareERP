<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_reporting_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('framework', 40)->default('nfrs_for_smes');
            $table->string('presentation_currency', 10)->default('NPR');
            $table->text('basis_of_preparation')->nullable();
            $table->json('account_mappings')->nullable();
            $table->timestamps();

            $table->unique('company_id');
            $table->index('framework');
        });

        Schema::create('financial_report_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('framework', 40);
            $table->string('section_key', 80);
            $table->string('note_key', 80);
            $table->string('title');
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'period_start', 'period_end', 'section_key', 'note_key'], 'financial_report_notes_unique');
            $table->index(['company_id', 'framework']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_report_notes');
        Schema::dropIfExists('company_reporting_profiles');
    }
};