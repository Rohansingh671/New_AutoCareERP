<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\WarrantyClaim;
use App\Models\Bill;
use App\Models\BillItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class WarrantyController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = WarrantyClaim::where('company_id', $companyId)
            ->with(['bill', 'billItem', 'product']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $claims = $query->latest('claim_date')->paginate(15)->withQueryString();

        // Stats
        $totalClaims = WarrantyClaim::where('company_id', $companyId)->count();
        $pendingClaims = WarrantyClaim::where('company_id', $companyId)->where('status', 'pending')->count();
        $inProgressClaims = WarrantyClaim::where('company_id', $companyId)->where('status', 'in_progress')->count();
        $resolvedClaims = WarrantyClaim::where('company_id', $companyId)->whereIn('status', ['approved', 'completed'])->count();

        // Active warranties (component-based)
        $activeWarranties = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId))
            ->where(function ($q) {
                $q->where('battery_warranty_end_date', '>=', now())
                    ->orWhere('motor_warranty_end_date', '>=', now())
                    ->orWhere('controller_warranty_end_date', '>=', now())
                    ->orWhere('converter_warranty_end_date', '>=', now());
            })
            ->count();

        // Expiring warranties (within 30 days)
        $expiringWarranties = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId))
            ->where(function ($q) {
                $q->whereBetween('battery_warranty_end_date', [now(), now()->addDays(30)])
                    ->orWhereBetween('motor_warranty_end_date', [now(), now()->addDays(30)])
                    ->orWhereBetween('controller_warranty_end_date', [now(), now()->addDays(30)])
                    ->orWhereBetween('converter_warranty_end_date', [now(), now()->addDays(30)]);
            })
            ->count();

        return view('warranty.index', compact(
            'claims',
            'totalClaims',
            'pendingClaims',
            'inProgressClaims',
            'resolvedClaims',
            'activeWarranties',
            'expiringWarranties'
        ));
    }

    public function activeWarranties(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId))
            ->where(function ($q) {
                $q->whereNotNull('battery_warranty_duration')
                    ->orWhereNotNull('motor_warranty_duration')
                    ->orWhereNotNull('controller_warranty_duration')
                    ->orWhereNotNull('converter_warranty_duration');
            })
            ->with(['bill', 'product']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhereHas('bill', fn($bq) => $bq->where('customer_name', 'like', "%{$search}%"));
            });
        }

        // Component-based filtering
        if ($request->warranty_status === 'active') {
            $query->where(function ($q) {
                $q->where('battery_warranty_end_date', '>=', now())
                    ->orWhere('motor_warranty_end_date', '>=', now())
                    ->orWhere('controller_warranty_end_date', '>=', now())
                    ->orWhere('converter_warranty_end_date', '>=', now());
            });
        } elseif ($request->warranty_status === 'expired') {
            $query->where(function ($q) {
                $q->where('battery_warranty_end_date', '<', now())
                    ->orWhere('motor_warranty_end_date', '<', now())
                    ->orWhere('controller_warranty_end_date', '<', now())
                    ->orWhere('converter_warranty_end_date', '<', now());
            });
        } elseif ($request->warranty_status === 'expiring_soon') {
            $query->where(function ($q) {
                $q->whereBetween('battery_warranty_end_date', [now(), now()->addDays(30)])
                    ->orWhereBetween('motor_warranty_end_date', [now(), now()->addDays(30)])
                    ->orWhereBetween('controller_warranty_end_date', [now(), now()->addDays(30)])
                    ->orWhereBetween('converter_warranty_end_date', [now(), now()->addDays(30)]);
            });
        }

        $warranties = $query->latest('warranty_start_date')->paginate(15)->withQueryString();

        // Get component-wise statistics
        $stats = $this->getComponentWarrantyStats($companyId);

        return view('warranty.active', compact('warranties', 'stats'));
    }

    // NEW METHOD: Show all warranties for a specific product
    public function productWarranties(BillItem $billItem)
    {
        $companyId = auth()->user()->company_id;

        // Verify the bill item belongs to the user's company
        if ($billItem->bill->company_id !== $companyId) {
            abort(403);
        }

        $billItem->load('bill');

        // Get all component warranties for this product
        $components = [];

        // Battery
        if ($billItem->battery_warranty_duration) {
            $batterySerialNumbers = $billItem->battery_serial_numbers ? explode("\n", trim($billItem->battery_serial_numbers)) : [];
            $batterySerialNumbers = array_filter(array_map('trim', $batterySerialNumbers));

            $batteryEndDate = $billItem->battery_warranty_end_date ? Carbon::parse($billItem->battery_warranty_end_date) : null;

            $components['battery'] = [
                'label' => 'Battery',
                'icon' => 'fa-car-battery',
                'color' => 'blue',
                'duration' => $billItem->battery_warranty_duration,
                'end_date' => $batteryEndDate,
                'is_active' => $batteryEndDate && $batteryEndDate->isFuture(),
                'serial_numbers' => $batterySerialNumbers,
                'serial_number' => null, // Multiple batteries, handled separately
            ];
        }

        // Motor
        if ($billItem->motor_warranty_duration && $billItem->motor_number) {
            $motorEndDate = $billItem->motor_warranty_end_date ? Carbon::parse($billItem->motor_warranty_end_date) : null;

            $components['motor'] = [
                'label' => 'Motor',
                'icon' => 'fa-microchip',
                'color' => 'purple',
                'duration' => $billItem->motor_warranty_duration,
                'end_date' => $motorEndDate,
                'is_active' => $motorEndDate && $motorEndDate->isFuture(),
                'serial_number' => $billItem->motor_number,  // ← Added serial number
                'serial_numbers' => null,
            ];
        }

        // Controller
        if ($billItem->controller_warranty_duration && $billItem->controller_number) {
            $controllerEndDate = $billItem->controller_warranty_end_date ? Carbon::parse($billItem->controller_warranty_end_date) : null;

            $components['controller'] = [
                'label' => 'Controller',
                'icon' => 'fa-gamepad',
                'color' => 'indigo',
                'duration' => $billItem->controller_warranty_duration,
                'end_date' => $controllerEndDate,
                'is_active' => $controllerEndDate && $controllerEndDate->isFuture(),
                'serial_number' => $billItem->controller_number,  // ← Added serial number
                'serial_numbers' => null,
            ];
        }

        // Converter
        if ($billItem->converter_warranty_duration && $billItem->converter_number) {
            $converterEndDate = $billItem->converter_warranty_end_date ? Carbon::parse($billItem->converter_warranty_end_date) : null;

            $components['converter'] = [
                'label' => 'Converter',
                'icon' => 'fa-exchange-alt',
                'color' => 'cyan',
                'duration' => $billItem->converter_warranty_duration,
                'end_date' => $converterEndDate,
                'is_active' => $converterEndDate && $converterEndDate->isFuture(),
                'serial_number' => $billItem->converter_number,  // ← Added serial number
                'serial_numbers' => null,
            ];
        }

        return view('warranty.product-warranties', compact('billItem', 'components'));
    }

    protected function getComponentWarrantyStats($companyId)
    {
        $billItems = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId));

        $now = now();
        $thirtyDaysLater = now()->addDays(30);

        return [
            'total_active' => (clone $billItems)->where(function ($q) use ($now) {
                $q->where('battery_warranty_end_date', '>', $now)
                    ->orWhere('motor_warranty_end_date', '>', $now)
                    ->orWhere('controller_warranty_end_date', '>', $now)
                    ->orWhere('converter_warranty_end_date', '>', $now);
            })->count(),

            'expiring_soon' => (clone $billItems)->where(function ($q) use ($now, $thirtyDaysLater) {
                $q->whereBetween('battery_warranty_end_date', [$now, $thirtyDaysLater])
                    ->orWhereBetween('motor_warranty_end_date', [$now, $thirtyDaysLater])
                    ->orWhereBetween('controller_warranty_end_date', [$now, $thirtyDaysLater])
                    ->orWhereBetween('converter_warranty_end_date', [$now, $thirtyDaysLater]);
            })->count(),

            'expired' => (clone $billItems)->where(function ($q) use ($now) {
                $q->where('battery_warranty_end_date', '<', $now)
                    ->orWhere('motor_warranty_end_date', '<', $now)
                    ->orWhere('controller_warranty_end_date', '<', $now)
                    ->orWhere('converter_warranty_end_date', '<', $now);
            })->count(),
        ];
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;

        // Pre-fill from query params if coming from a bill item
        $billItem = null;
        $bill = null;
        $preselectedComponent = $request->query('component');
        $preselectedSerialNumber = $request->query('serial_number');

        if ($request->bill_item_id) {
            $billItem = BillItem::with('bill', 'product')->find($request->bill_item_id);
            if ($billItem) {
                $bill = $billItem->bill;
            }
        }

        // Get available components with warranty
        $availableComponents = [];
        if ($billItem) {
            $components = ['battery', 'motor', 'controller', 'converter'];
            foreach ($components as $component) {
                $durationField = $component . '_warranty_duration';
                $endDateField = $component . '_warranty_end_date';

                if ($billItem->$durationField && $billItem->$endDateField) {
                    $endDate = Carbon::parse($billItem->$endDateField);
                    if ($endDate->isFuture()) {
                        $availableComponents[$component] = [
                            'label' => ucfirst($component),
                            'duration' => $billItem->$durationField,
                            'end_date' => $endDate,
                            'days_left' => now()->diffInDays($endDate),
                            'status' => $endDate->diffInDays(now()) <= 30 ? 'expiring_soon' : 'active'
                        ];
                    }
                }
            }
        }

        return view('warranty.form', compact('billItem', 'bill', 'availableComponents', 'preselectedComponent', 'preselectedSerialNumber'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'bill_item_id' => 'required|exists:bill_items,id',
            'claimed_components' => 'required|array|min:1',
            'claimed_components.*' => 'in:battery,motor,controller,converter',
            'claimed_serial_number' => 'nullable|string',  // For battery specific serial
            'component_number' => 'nullable|string',
            'claim_date' => 'required|date',
            'issue_description' => 'required|string|min:10|max:2000',
            'notes' => 'nullable|string|max:1000',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        $billItem = BillItem::with('bill', 'product')->findOrFail($validated['bill_item_id']);
        $bill = Bill::findOrFail($validated['bill_id']);

        // Verify bill belongs to this company
        if ($bill->company_id !== $companyId) {
            abort(403);
        }

        // Validate that claimed components are actually under warranty
        $claimedComponents = $validated['claimed_components'];
        $invalidComponents = [];

        foreach ($claimedComponents as $component) {
            $endDateField = $component . '_warranty_end_date';
            if (!$billItem->$endDateField || Carbon::parse($billItem->$endDateField)->isPast()) {
                $invalidComponents[] = $component;
            }
        }

        if (!empty($invalidComponents)) {
            return back()->withErrors([
                'claimed_components' => 'The following components are not under active warranty: ' . implode(', ', $invalidComponents)
            ])->withInput();
        }

        // Determine the component number to store
        $componentNumber = null;
        if ($validated['component_number'] ?? false) {
            $componentNumber = $validated['component_number'];
        } elseif ($validated['claimed_serial_number'] ?? false) {
            $componentNumber = $validated['claimed_serial_number'];
        } elseif (count($claimedComponents) === 1) {
            // For single component claims, fetch the number from bill_item
            $singleComponent = $claimedComponents[0];
            switch ($singleComponent) {
                case 'battery':
                    // For battery, we need to know which specific battery
                    // This should be passed via component_number or claimed_serial_number
                    $componentNumber = null; // Will be set when specific battery is selected
                    break;
                case 'motor':
                    $componentNumber = $billItem->motor_number;
                    break;
                case 'controller':
                    $componentNumber = $billItem->controller_number;
                    break;
                case 'converter':
                    $componentNumber = $billItem->converter_number;
                    break;
            }
        }


        // Handle image uploads
        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('warranty-claims/' . $companyId, 'public');
            }
        }

        $claim = WarrantyClaim::create([
            'company_id' => $companyId,
            'bill_id' => $validated['bill_id'],
            'bill_item_id' => $validated['bill_item_id'],
            'product_id' => $billItem->product_id,
            'claim_number' => WarrantyClaim::generateClaimNumber($companyId),
            'customer_name' => $bill->customer_name,
            'customer_phone' => $bill->customer_phone,
            'serial_number' => $billItem->serial_number ?? null,
            'component_number' => $componentNumber,
            'claimed_components' => $claimedComponents,
            'claim_date' => $validated['claim_date'],
            'issue_description' => $validated['issue_description'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'images' => !empty($imagePaths) ? $imagePaths : null,
        ]);

        return redirect()->route('warranty.show', $claim)
            ->with('success', 'Warranty claim #' . $claim->claim_number . ' created successfully.');
    }

    public function show(WarrantyClaim $warrantyClaim)
    {
        $this->authorizeAccess($warrantyClaim);
        $warrantyClaim->load(['bill', 'billItem.product', 'product']);

        return view('warranty.show', ['claim' => $warrantyClaim]);
    }

    public function updateStatus(Request $request, WarrantyClaim $warrantyClaim)
    {
        $this->authorizeAccess($warrantyClaim);

        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,approved,rejected,completed',
            'resolution' => 'nullable|string|max:2000',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        $data = ['status' => $validated['status']];

        if (in_array($validated['status'], ['approved', 'completed', 'rejected']) && !empty($validated['resolution'])) {
            $data['resolution'] = $validated['resolution'];
        }

        if (in_array($validated['status'], ['completed', 'rejected'])) {
            $data['resolved_date'] = now();
        }

        // Handle new image uploads — append to existing
        if ($request->hasFile('images')) {
            $existingImages = $warrantyClaim->images ?? [];
            foreach ($request->file('images') as $image) {
                $existingImages[] = $image->store('warranty-claims/' . $warrantyClaim->company_id, 'public');
            }
            $data['images'] = $existingImages;
        }

        $warrantyClaim->update($data);

        return back()->with('success', 'Warranty claim status updated.');
    }

    public function destroy(WarrantyClaim $warrantyClaim)
    {
        $this->authorizeAccess($warrantyClaim);

        // Delete uploaded images
        if (!empty($warrantyClaim->images)) {
            foreach ($warrantyClaim->images as $imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        $warrantyClaim->delete();

        return redirect()->route('warranty.index')
            ->with('success', 'Warranty claim deleted.');
    }

    public function deleteImage(Request $request, WarrantyClaim $warrantyClaim)
    {
        $this->authorizeAccess($warrantyClaim);

        $imageIndex = $request->input('image_index');
        $images = $warrantyClaim->images ?? [];

        if (isset($images[$imageIndex])) {
            Storage::disk('public')->delete($images[$imageIndex]);
            array_splice($images, $imageIndex, 1);
            $warrantyClaim->update(['images' => !empty($images) ? $images : null]);
        }

        return back()->with('success', 'Image removed.');
    }

    protected function authorizeAccess(WarrantyClaim $warrantyClaim)
    {
        if ($warrantyClaim->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    public function updateDefaultTerms(Request $request)
    {
        $validated = $request->validate([
            'default_warranty_terms' => 'nullable|string|max:5000',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];
        $settings['default_warranty_terms'] = $validated['default_warranty_terms'];

        $company->update(['settings' => $settings]);

        return back()->with('success', 'Default warranty terms updated successfully.');
    }
}
