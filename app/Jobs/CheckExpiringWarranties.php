<?php

namespace App\Jobs;

use App\Models\BillItem;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckExpiringWarranties implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        $components = ['battery', 'motor', 'controller', 'converter'];
        $expiringItems = [];
        
        foreach ($components as $component) {
            $endDateField = $component . '_warranty_end_date';
            $durationField = $component . '_warranty_duration';
            
            $items = BillItem::whereNotNull($durationField)
                ->whereBetween($endDateField, [Carbon::now(), Carbon::now()->addDays(30)])
                ->with(['bill', 'product'])
                ->get();
                
            foreach ($items as $item) {
                $expiringItems[] = [
                    'component' => ucfirst($component),
                    'product' => $item->product_name,
                    'customer' => $item->bill->customer_name ?? 'N/A',
                    'end_date' => $item->$endDateField,
                    'days_left' => Carbon::now()->diffInDays($item->$endDateField)
                ];
            }
        }
        
        // Send notification to admin
        if (count($expiringItems) > 0) {
            // Send email or database notification
            \Log::info('Expiring warranties', $expiringItems);
        }
    }
}