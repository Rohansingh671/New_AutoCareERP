<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BillOfMaterial;
use App\Models\BomItem;
use App\Models\Product;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManufacturingController extends Controller
{
    // ─── BOM Methods ───────────────────────────────────────────

    public function bomIndex(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = BillOfMaterial::where('company_id', $companyId)
            ->with(['product', 'items']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('product', fn($q2) => $q2->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $boms = $query->latest()->paginate(15)->withQueryString();

        return view('manufacturing.bom-index', compact('boms'));
    }

    public function bomCreate()
    {
        $companyId = auth()->user()->company_id;
        $products = Product::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get();

        return view('manufacturing.bom-form', [
            'bom' => null,
            'products' => $products,
        ]);
    }

    public function bomShow($id)
    {
        $companyId = auth()->user()->company_id;
        $bom = BillOfMaterial::where('company_id', $companyId)
            ->with(['product', 'items.rawMaterial'])
            ->findOrFail($id);

        return view('manufacturing.bom-show', compact('bom'));
    }

    public function bomStore(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'product_id' => 'required|exists:products,id',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'items' => 'required|array|min:1',
            'items.*.raw_material_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string|max:50',
            'items.*.wastage_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($validated, $companyId) {
            $bom = BillOfMaterial::create([
                'company_id' => $companyId,
                'product_id' => $validated['product_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            foreach ($validated['items'] as $item) {
                BomItem::create([
                    'bom_id' => $bom->id,
                    'raw_material_id' => $item['raw_material_id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'wastage_percent' => $item['wastage_percent'] ?? 0,
                ]);
            }
        });

        return redirect()->route('manufacturing.bom.index')->with('success', 'Bill of Material created successfully.');
    }

    public function bomEdit($id)
    {
        $companyId = auth()->user()->company_id;
        $bom = BillOfMaterial::where('company_id', $companyId)->with('items')->findOrFail($id);
        $products = Product::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get();

        return view('manufacturing.bom-form', compact('bom', 'products'));
    }

    public function bomUpdate(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $bom = BillOfMaterial::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'product_id' => 'required|exists:products,id',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'items' => 'required|array|min:1',
            'items.*.raw_material_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string|max:50',
            'items.*.wastage_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($bom, $validated) {
            $bom->update([
                'product_id' => $validated['product_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            // Delete old items and insert new
            $bom->items()->delete();

            foreach ($validated['items'] as $item) {
                BomItem::create([
                    'bom_id' => $bom->id,
                    'raw_material_id' => $item['raw_material_id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'wastage_percent' => $item['wastage_percent'] ?? 0,
                ]);
            }
        });

        return redirect()->route('manufacturing.bom.index')->with('success', 'Bill of Material updated successfully.');
    }

    public function bomDestroy($id)
    {
        $companyId = auth()->user()->company_id;
        $bom = BillOfMaterial::where('company_id', $companyId)->findOrFail($id);

        if ($bom->workOrders()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete BOM with existing work orders.');
        }

        DB::transaction(function () use ($bom) {
            $bom->items()->delete();
            $bom->delete();
        });

        return redirect()->route('manufacturing.bom.index')->with('success', 'Bill of Material deleted successfully.');
    }

    // ─── Work Order Methods ────────────────────────────────────

    public function workOrderIndex(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = WorkOrder::where('company_id', $companyId)
            ->with(['billOfMaterial.product', 'creator']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('work_order_number', 'like', "%{$search}%")
                  ->orWhereHas('billOfMaterial', fn($q2) => $q2->where('name', 'like', "%{$search}%"));
            });
        }

        $workOrders = $query->latest()->paginate(15)->withQueryString();

        return view('manufacturing.workorder-index', compact('workOrders'));
    }

    public function workOrderCreate()
    {
        $companyId = auth()->user()->company_id;
        $boms = BillOfMaterial::where('company_id', $companyId)
            ->where('is_active', true)
            ->with(['product', 'items.rawMaterial'])
            ->orderBy('name')
            ->get();

        return view('manufacturing.workorder-form', compact('boms'));
    }

    public function workOrderStore(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'bom_id' => 'required|exists:bill_of_materials,id',
            'quantity' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'expected_completion_date' => 'required|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Auto-generate work order number: WO-YYYYMMDD-XXX
        $today = now()->format('Ymd');
        $count = WorkOrder::where('company_id', $companyId)
            ->where('work_order_number', 'like', "WO-{$today}-%")
            ->count();
        $number = sprintf('WO-%s-%03d', $today, $count + 1);

        WorkOrder::create([
            'company_id' => $companyId,
            'bom_id' => $validated['bom_id'],
            'work_order_number' => $number,
            'quantity' => $validated['quantity'],
            'start_date' => $validated['start_date'],
            'expected_completion_date' => $validated['expected_completion_date'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('manufacturing.workorders.index')->with('success', 'Work Order created successfully.');
    }

    public function workOrderShow($id)
    {
        $companyId = auth()->user()->company_id;
        $workOrder = WorkOrder::where('company_id', $companyId)
            ->with(['billOfMaterial.product', 'billOfMaterial.items.rawMaterial', 'creator'])
            ->findOrFail($id);

        return view('manufacturing.workorder-show', compact('workOrder'));
    }

    public function workOrderUpdateStatus(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $workOrder = WorkOrder::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled',
        ]);

        $newStatus = $validated['status'];

        DB::transaction(function () use ($workOrder, $newStatus) {
            if ($newStatus === 'completed') {
                $workOrder->actual_completion_date = now();

                // Deduct raw materials from stock
                $bom = $workOrder->billOfMaterial()->with('items')->first();
                if ($bom) {
                    foreach ($bom->items as $item) {
                        $totalNeeded = $item->quantity * $workOrder->quantity * (1 + ($item->wastage_percent / 100));
                        $rawMaterial = Product::find($item->raw_material_id);
                        if ($rawMaterial) {
                            $rawMaterial->decrement('stock_quantity', (int) ceil($totalNeeded));
                        }
                    }

                    // Add finished product to stock
                    $finishedProduct = Product::find($bom->product_id);
                    if ($finishedProduct) {
                        $finishedProduct->increment('stock_quantity', $workOrder->quantity);
                    }
                }
            }

            $workOrder->status = $newStatus;
            $workOrder->save();
        });

        return redirect()->route('manufacturing.workorders.show', $workOrder->id)
            ->with('success', 'Work order status updated to ' . str_replace('_', ' ', $newStatus) . '.');
    }
}
