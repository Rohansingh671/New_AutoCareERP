<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\DeliveryChallan;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryChallanController extends Controller
{
    use BuildsProductPicker;

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = DeliveryChallan::where('company_id', $companyId)->with('items');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('challan_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $challans = $query->latest('delivery_date')->paginate(15)->withQueryString();

        return view('delivery-challans.index', compact('challans'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $picker = $this->productPickerData($companyId);
        $bills = Bill::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->limit(50)
            ->get(['id', 'bill_number', 'customer_name', 'customer_address', 'customer_phone']);

        $selectedBill = null;
        $billItems = [];
        if ($request->bill_id) {
            $selectedBill = Bill::where('company_id', $companyId)->with('items')->find($request->bill_id);
            if ($selectedBill) {
                $billItems = $selectedBill->items->map(function ($item) {
                    return [
                        'product_id' => $item->product_id,
                        'description' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit' => 'pcs',
                    ];
                })->toArray();
            }
        }

        $nextNumber = $this->generateChallanNumber();

        return view('delivery-challans.form', array_merge($picker, compact('bills', 'selectedBill', 'billItems', 'nextNumber')));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bill_id' => 'nullable|exists:bills,id',
            'customer_name' => 'required|string|max:255',
            'customer_address' => 'nullable|string',
            'customer_phone' => 'nullable|string|max:20',
            'delivery_date' => 'required|date',
            'delivery_address' => 'nullable|string',
            'vehicle_number' => 'nullable|string|max:50',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string|max:20',
        ]);

        DB::beginTransaction();
        try {
            $items = $validated['items'];

            $challan = DeliveryChallan::create([
                'company_id' => auth()->user()->company_id,
                'challan_number' => $this->generateChallanNumber(),
                'bill_id' => $validated['bill_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'delivery_date' => $validated['delivery_date'],
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'driver_name' => $validated['driver_name'] ?? null,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $challan->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? 'pcs',
                ]);
            }

            ActivityLogger::log('created', $challan, "Created delivery challan {$challan->challan_number}");

            DB::commit();

            return redirect()->route('delivery-challans.show', $challan->id)
                ->with('success', 'Delivery challan created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create delivery challan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $challan = DeliveryChallan::where('company_id', auth()->user()->company_id)
            ->with(['items.product', 'bill', 'creator'])
            ->findOrFail($id);

        return view('delivery-challans.show', compact('challan'));
    }

    public function edit($id)
    {
        $challan = DeliveryChallan::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($challan->status === 'delivered') {
            return redirect()->route('delivery-challans.show', $id)
                ->with('error', 'Delivered challans cannot be edited.');
        }

        $companyId = auth()->user()->company_id;
        $bills = Bill::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->limit(50)
            ->get(['id', 'bill_number', 'customer_name', 'customer_address', 'customer_phone']);

        $challan->load('items');
        $productIds = $challan->items->pluck('product_id')->filter()->unique()->values()->all();
        $picker = $this->productPickerData($companyId, $productIds);

        return view('delivery-challans.form', array_merge($picker, compact('challan', 'bills')));
    }

    public function update(Request $request, $id)
    {
        $challan = DeliveryChallan::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($challan->status === 'delivered') {
            return redirect()->route('delivery-challans.show', $id)
                ->with('error', 'Delivered challans cannot be edited.');
        }

        $validated = $request->validate([
            'bill_id' => 'nullable|exists:bills,id',
            'customer_name' => 'required|string|max:255',
            'customer_address' => 'nullable|string',
            'customer_phone' => 'nullable|string|max:20',
            'delivery_date' => 'required|date',
            'delivery_address' => 'nullable|string',
            'vehicle_number' => 'nullable|string|max:50',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string|max:20',
        ]);

        DB::beginTransaction();
        try {
            $items = $validated['items'];

            $challan->update([
                'bill_id' => $validated['bill_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'delivery_date' => $validated['delivery_date'],
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'driver_name' => $validated['driver_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $challan->items()->delete();
            foreach ($items as $item) {
                $challan->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? 'pcs',
                ]);
            }

            ActivityLogger::log('updated', $challan, "Updated delivery challan {$challan->challan_number}");

            DB::commit();

            return redirect()->route('delivery-challans.show', $challan->id)
                ->with('success', 'Delivery challan updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update delivery challan: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $challan = DeliveryChallan::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($challan->status === 'delivered') {
            return redirect()->route('delivery-challans.index')
                ->with('error', 'Delivered challans cannot be deleted.');
        }

        $challan->items()->delete();
        $challan->delete();

        ActivityLogger::log('deleted', $challan, "Deleted delivery challan {$challan->challan_number}");

        return redirect()->route('delivery-challans.index')
            ->with('success', 'Delivery challan deleted successfully.');
    }

    public function updateStatus(Request $request, $id)
    {
        $challan = DeliveryChallan::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,in_transit,delivered,returned',
        ]);

        $challan->update(['status' => $validated['status']]);

        ActivityLogger::log('updated', $challan, "Updated delivery challan {$challan->challan_number} status to {$validated['status']}");

        return redirect()->route('delivery-challans.show', $challan->id)
            ->with('success', 'Delivery challan status updated successfully.');
    }

    public function pdf($id)
    {
        $challan = DeliveryChallan::where('company_id', auth()->user()->company_id)
            ->with(['items.product', 'company', 'bill'])
            ->findOrFail($id);

        $company = $challan->company;

        $pdf = Pdf::loadView('pdf.delivery-challan', compact('challan', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $challan->challan_number);

        return $pdf->download("delivery-challan-{$safeNumber}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('delivery_challans', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $challans = DeliveryChallan::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['items.product', 'company', 'bill'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($challans->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No delivery challans found for export.'], 404);
        }

        $renderedChallans = $challans->map(function ($challan) {
            $company = $challan->company;
            return view('pdf.delivery-challan', compact('challan', 'company'))->render();
        });

        $styles = $this->extractPdfStyles($renderedChallans->first());
        $pages = $renderedChallans->map(fn(string $html) => $this->extractPdfBody($html))->all();

        $pdf = Pdf::loadView('pdf.delivery-challans-combined', compact('styles', 'pages'));
        $fileName = 'delivery-challans-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,mark_pending,mark_in_transit,mark_delivered,mark_returned',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:delivery_challans,id',
        ]);

        $companyId = auth()->user()->company_id;
        $challans = DeliveryChallan::where('company_id', $companyId)->whereIn('id', $validated['ids'])->get();

        if ($challans->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No delivery challans found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'delete') {
            foreach ($challans as $challan) {
                $challan->delete();
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} delivery challan(s) deleted successfully."]);
        }

        $statusMap = [
            'mark_pending' => 'pending',
            'mark_in_transit' => 'in_transit',
            'mark_delivered' => 'delivered',
            'mark_returned' => 'returned',
        ];

        if (array_key_exists($validated['action'], $statusMap)) {
            $status = $statusMap[$validated['action']];
            foreach ($challans as $challan) {
                $challan->update(['status' => $status]);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} delivery challan(s) marked as {$status}."]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }

    private function extractPdfStyles(string $html): string
    {
        if (preg_match('/<style\b[^>]*>(.*?)<\/style>/is', $html, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function extractPdfBody(string $html): string
    {
        if (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            return $matches[1];
        }
        return $html;
    }

    protected function generateChallanNumber(): string
    {
        $companyId = auth()->user()->company_id;
        $prefix = 'DC-' . date('Ymd') . '-';

        return DB::transaction(function () use ($companyId, $prefix) {
            $last = DeliveryChallan::where('company_id', $companyId)
                ->where('challan_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $number = 1;
            if ($last) {
                $number = intval(substr($last->challan_number, strlen($prefix))) + 1;
            }

            return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
        });
    }
}
