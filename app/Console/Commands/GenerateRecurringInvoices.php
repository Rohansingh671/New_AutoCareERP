<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RecurringInvoice;
use App\Models\Bill;
use App\Models\BillItem;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GenerateRecurringInvoices extends Command
{
    protected $signature = 'invoices:generate-recurring';
    protected $description = 'Generate bills from active recurring invoices that are due';

    public function handle()
    {
        $dueInvoices = RecurringInvoice::where('is_active', true)
            ->whereDate('next_invoice_date', '<=', now())
            ->with('items')
            ->get();

        if ($dueInvoices->isEmpty()) {
            $this->info('No recurring invoices are due.');
            return 0;
        }

        $generated = 0;
        $errors = 0;

        foreach ($dueInvoices as $recurring) {
            DB::beginTransaction();
            try {
                $companyId = $recurring->company_id;

                // Generate bill number
                $fy = $this->getFiscalYearPrefix();
                $prefix = $fy . '/';
                $lastBill = Bill::where('company_id', $companyId)
                    ->where('bill_number', 'LIKE', $prefix . '%')
                    ->lockForUpdate()
                    ->orderByDesc('id')
                    ->first();

                $number = 1;
                if ($lastBill) {
                    $number = intval(substr($lastBill->bill_number, strlen($prefix))) + 1;
                }
                $billNumber = $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);

                $bill = Bill::create([
                    'company_id' => $companyId,
                    'bill_number' => $billNumber,
                    'customer_name' => $recurring->customer_name,
                    'customer_pan' => $recurring->customer_pan,
                    'customer_address' => $recurring->customer_address,
                    'customer_phone' => $recurring->customer_phone,
                    'bill_date' => now(),
                    'subtotal' => $recurring->subtotal,
                    'tax_amount' => $recurring->tax_amount,
                    'discount_amount' => $recurring->discount_amount,
                    'total_amount' => $recurring->total_amount,
                    'payment_status' => 'unpaid',
                    'paid_amount' => 0,
                    'notes' => $recurring->notes,
                ]);

                foreach ($recurring->items as $item) {
                    $bill->items()->create([
                        'product_id' => $item->product_id,
                        'product_name' => $item->description,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->rate,
                        'tax_rate' => $item->tax_percent,
                        'total' => $item->amount + ($item->amount * $item->tax_percent / 100),
                    ]);
                }

                // Calculate next invoice date based on frequency
                $nextDate = Carbon::parse($recurring->next_invoice_date);
                switch ($recurring->frequency) {
                    case 'weekly':
                        $nextDate->addWeek();
                        break;
                    case 'monthly':
                        $nextDate->addMonth();
                        break;
                    case 'quarterly':
                        $nextDate->addMonths(3);
                        break;
                    case 'yearly':
                        $nextDate->addYear();
                        break;
                }

                $recurring->update([
                    'last_generated_date' => now(),
                    'next_invoice_date' => $nextDate,
                ]);

                ActivityLogger::log('generated', $bill, "Auto-generated bill {$bill->bill_number} from recurring invoice #{$recurring->id}");

                DB::commit();
                $generated++;
                $this->info("Generated bill {$bill->bill_number} for {$recurring->customer_name}");
            } catch (\Exception $e) {
                DB::rollBack();
                $errors++;
                $this->error("Failed to generate bill for recurring #{$recurring->id}: {$e->getMessage()}");
            }
        }

        $this->info("Done. Generated: {$generated}, Errors: {$errors}");
        return $errors > 0 ? 1 : 0;
    }

    private function getFiscalYearPrefix(): string
    {
        if (function_exists('fiscal_year_prefix')) {
            return fiscal_year_prefix();
        }

        $now = Carbon::now();
        $year = $now->month >= 7 ? $now->year : $now->year - 1;
        return $year . '/' . ($year + 1);
    }
}
