<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        //  For MySQL - Modify enum to include 'job_sale'
        DB::statement("ALTER TABLE journal_entries MODIFY COLUMN voucher_type ENUM(
            'sales', 
            'job_sale', 
            'purchase', 
            'payment', 
            'receipt', 
            'journal',
            'contra', 
            'credit_note', 
            'debit_note', 
            'salary', 
            'expense',
            'income', 
            'opening_balance', 
            'closing'
        ) NOT NULL");
    }

    public function down(): void
    {
        //  Revert to original enum without 'job_sale'
        DB::statement("ALTER TABLE journal_entries MODIFY COLUMN voucher_type ENUM(
            'sales', 
            'purchase', 
            'payment', 
            'receipt', 
            'journal',
            'contra', 
            'credit_note', 
            'debit_note', 
            'salary', 
            'expense',
            'income', 
            'opening_balance', 
            'closing'
        ) NOT NULL");
    }
};