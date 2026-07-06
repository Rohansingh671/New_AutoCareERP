<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DeliveryTrip;
use App\Models\DeliveryTripItem;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Bill;
use App\Models\DeliveryChallan;
use App\Models\Branch;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryTripController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = DeliveryTrip::where('company_id', $companyId)
            ->with(['vehicle', 'driver.employee', 'branch'])
            ->withCount('items');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('trip_number', 'like', "%{$request->search}%")
                  ->orWhere('origin_address', 'like', "%{$request->search}%")
                  ->orWhere('destination_address', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->trip_type) {
            $query->where('trip_type', $request->trip_type);
        }

        if ($request->vehicle_id) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->driver_id) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->date_from) {
            $query->whereDate('trip_date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('trip_date', '<=', $request->date_to);
        }

        $trips = $query->latest('trip_date')->paginate(15)->withQueryString();

        $vehicles = Vehicle::where('company_id', $companyId)->forGoodsDelivery()->active()->get();
        $drivers = Driver::where('company_id', $companyId)->where('status', '!=', 'inactive')->with('employee')->get();

        return view('transportation.delivery-trips.index', compact('trips', 'vehicles', 'drivers'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $vehicles = Vehicle::where('company_id', $companyId)->forGoodsDelivery()->active()->get();
        $drivers = Driver::where('company_id', $companyId)->available()->with('employee')->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        // Get recent unpicked bills and challans
        $bills = Bill::where('company_id', $companyId)
            ->whereIn('status', ['paid', 'partial', 'unpaid'])
            ->whereNotIn('id', function ($q) use ($companyId) {
                $q->select('bill_id')
                    ->from('delivery_trip_items')
                    ->join('delivery_trips', 'delivery_trips.id', '=', 'delivery_trip_items.trip_id')
                    ->where('delivery_trips.company_id', $companyId)
                    ->whereNotNull('bill_id');
            })
            ->latest('bill_date')
            ->limit(50)
            ->get(['id', 'bill_number', 'customer_name', 'customer_address', 'customer_phone']);

        $challans = DeliveryChallan::where('company_id', $companyId)
            ->where('status', 'pending')
            ->whereNotIn('id', function ($q) use ($companyId) {
                $q->select('delivery_challan_id')
                    ->from('delivery_trip_items')
                    ->join('delivery_trips', 'delivery_trips.id', '=', 'delivery_trip_items.trip_id')
                    ->where('delivery_trips.company_id', $companyId)
                    ->whereNotNull('delivery_challan_id');
            })
            ->latest('delivery_date')
            ->limit(50)
            ->get();

        $nextNumber = DeliveryTrip::generateTripNumber($companyId);

        return view('transportation.delivery-trips.form', compact('vehicles', 'drivers', 'branches', 'bills', 'challans', 'nextNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:drivers,id',
            'trip_date' => 'required|date',
            'trip_type' => 'required|in:delivery,pickup,transfer,other',
            'origin_address' => 'nullable|string|max:500',
            'destination_address' => 'nullable|string|max:500',
            'scheduled_start' => 'nullable|date',
            'scheduled_end' => 'nullable|date|after:scheduled_start',
            'start_odometer' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.bill_id' => 'nullable|exists:bills,id',
            'items.*.delivery_challan_id' => 'nullable|exists:delivery_challans,id',
            'items.*.customer_name' => 'required|string|max:255',
            'items.*.customer_phone' => 'nullable|string|max:20',
            'items.*.delivery_address' => 'required|string|max:500',
        ]);

        $companyId = auth()->user()->company_id;

        DB::beginTransaction();
        try {
            $trip = DeliveryTrip::create([
                'company_id' => $companyId,
                'branch_id' => $validated['branch_id'] ?? null,
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'],
                'trip_number' => DeliveryTrip::generateTripNumber($companyId),
                'trip_date' => $validated['trip_date'],
                'trip_type' => $validated['trip_type'],
                'origin_address' => $validated['origin_address'] ?? null,
                'destination_address' => $validated['destination_address'] ?? null,
                'scheduled_start' => $validated['scheduled_start'] ?? null,
                'scheduled_end' => $validated['scheduled_end'] ?? null,
                'start_odometer' => $validated['start_odometer'] ?? null,
                'status' => 'scheduled',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $index => $item) {
                $trip->items()->create([
                    'bill_id' => $item['bill_id'] ?? null,
                    'delivery_challan_id' => $item['delivery_challan_id'] ?? null,
                    'customer_name' => $item['customer_name'],
                    'customer_phone' => $item['customer_phone'] ?? null,
                    'delivery_address' => $item['delivery_address'],
                    'delivery_order' => $index + 1,
                    'status' => 'pending',
                ]);
            }

            // Update driver status
            Driver::where('id', $validated['driver_id'])->update(['status' => 'on_duty']);

            ActivityLogger::log('created', $trip, "Created delivery trip {$trip->trip_number}");

            DB::commit();
            return redirect()->route('delivery-trips.show', $trip->id)
                ->with('success', 'Delivery trip created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create trip: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)
            ->with(['vehicle', 'driver.employee', 'branch', 'items.bill', 'items.deliveryChallan'])
            ->findOrFail($id);

        return view('transportation.delivery-trips.show', compact('trip'));
    }

    public function edit($id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)
            ->with('items')
            ->findOrFail($id);

        if ($trip->status === 'completed') {
            return redirect()->route('delivery-trips.show', $id)
                ->with('error', 'Completed trips cannot be edited.');
        }

        $companyId = auth()->user()->company_id;
        $vehicles = Vehicle::where('company_id', $companyId)->forGoodsDelivery()->active()->get();
        $drivers = Driver::where('company_id', $companyId)->where('status', '!=', 'inactive')->with('employee')->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        $bills = Bill::where('company_id', $companyId)
            ->whereIn('status', ['paid', 'partial', 'unpaid'])
            ->latest('bill_date')
            ->limit(50)
            ->get(['id', 'bill_number', 'customer_name', 'customer_address', 'customer_phone']);

        $challans = DeliveryChallan::where('company_id', $companyId)
            ->where('status', 'pending')
            ->latest('delivery_date')
            ->limit(50)
            ->get();

        return view('transportation.delivery-trips.form', compact('trip', 'vehicles', 'drivers', 'branches', 'bills', 'challans'));
    }

    public function update(Request $request, $id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($trip->status === 'completed') {
            return redirect()->route('delivery-trips.show', $id)
                ->with('error', 'Completed trips cannot be edited.');
        }

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:drivers,id',
            'trip_date' => 'required|date',
            'trip_type' => 'required|in:delivery,pickup,transfer,other',
            'origin_address' => 'nullable|string|max:500',
            'destination_address' => 'nullable|string|max:500',
            'scheduled_start' => 'nullable|date',
            'scheduled_end' => 'nullable|date',
            'start_odometer' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|exists:delivery_trip_items,id',
            'items.*.bill_id' => 'nullable|exists:bills,id',
            'items.*.delivery_challan_id' => 'nullable|exists:delivery_challans,id',
            'items.*.customer_name' => 'required|string|max:255',
            'items.*.customer_phone' => 'nullable|string|max:20',
            'items.*.delivery_address' => 'required|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $trip->update([
                'branch_id' => $validated['branch_id'] ?? null,
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'],
                'trip_date' => $validated['trip_date'],
                'trip_type' => $validated['trip_type'],
                'origin_address' => $validated['origin_address'] ?? null,
                'destination_address' => $validated['destination_address'] ?? null,
                'scheduled_start' => $validated['scheduled_start'] ?? null,
                'scheduled_end' => $validated['scheduled_end'] ?? null,
                'start_odometer' => $validated['start_odometer'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update items
            $keepIds = [];
            foreach ($validated['items'] as $index => $itemData) {
                if (!empty($itemData['id'])) {
                    $item = DeliveryTripItem::find($itemData['id']);
                    if ($item && $item->trip_id == $trip->id) {
                        $item->update([
                            'bill_id' => $itemData['bill_id'] ?? null,
                            'delivery_challan_id' => $itemData['delivery_challan_id'] ?? null,
                            'customer_name' => $itemData['customer_name'],
                            'customer_phone' => $itemData['customer_phone'] ?? null,
                            'delivery_address' => $itemData['delivery_address'],
                            'delivery_order' => $index + 1,
                        ]);
                        $keepIds[] = $item->id;
                    }
                } else {
                    $newItem = $trip->items()->create([
                        'bill_id' => $itemData['bill_id'] ?? null,
                        'delivery_challan_id' => $itemData['delivery_challan_id'] ?? null,
                        'customer_name' => $itemData['customer_name'],
                        'customer_phone' => $itemData['customer_phone'] ?? null,
                        'delivery_address' => $itemData['delivery_address'],
                        'delivery_order' => $index + 1,
                        'status' => 'pending',
                    ]);
                    $keepIds[] = $newItem->id;
                }
            }

            // Remove items not in the update (only pending items)
            $trip->items()->whereNotIn('id', $keepIds)->where('status', 'pending')->delete();

            ActivityLogger::log('updated', $trip, "Updated delivery trip {$trip->trip_number}");

            DB::commit();
            return redirect()->route('delivery-trips.show', $trip->id)
                ->with('success', 'Delivery trip updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update trip: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($trip->status !== 'scheduled') {
            return redirect()->route('delivery-trips.index')
                ->with('error', 'Only scheduled trips can be deleted. Cancel the trip instead.');
        }

        $tripNumber = $trip->trip_number;
        $trip->items()->delete();
        $trip->delete();

        ActivityLogger::log('deleted', $trip, "Deleted delivery trip {$tripNumber}");

        return redirect()->route('delivery-trips.index')
            ->with('success', 'Delivery trip deleted successfully.');
    }

    /**
     * Start a trip
     */
    public function start(Request $request, $id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($trip->status !== 'scheduled') {
            return back()->with('error', 'Only scheduled trips can be started.');
        }

        $validated = $request->validate([
            'start_odometer' => 'nullable|numeric|min:0',
        ]);

        $trip->update([
            'status' => 'in_transit',
            'actual_start' => now(),
            'start_odometer' => $validated['start_odometer'] ?? $trip->start_odometer,
        ]);

        // Update all items to in_transit
        $trip->items()->where('status', 'pending')->update(['status' => 'in_transit']);

        // Update driver status
        $trip->driver()->update(['status' => 'on_duty']);

        ActivityLogger::log('updated', $trip, "Started delivery trip {$trip->trip_number}");

        return redirect()->route('delivery-trips.show', $trip->id)
            ->with('success', 'Trip started successfully.');
    }

    /**
     * Complete a trip
     */
    public function complete(Request $request, $id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($trip->status !== 'in_transit') {
            return back()->with('error', 'Only in-transit trips can be completed.');
        }

        $validated = $request->validate([
            'end_odometer' => 'nullable|numeric|min:0',
        ]);

        $distance = null;
        if ($trip->start_odometer && $validated['end_odometer']) {
            $distance = $validated['end_odometer'] - $trip->start_odometer;
        }

        $trip->update([
            'status' => 'completed',
            'actual_end' => now(),
            'end_odometer' => $validated['end_odometer'] ?? null,
            'distance_km' => $distance,
        ]);

        // Update vehicle odometer
        if ($validated['end_odometer']) {
            $trip->vehicle()->update(['current_odometer' => $validated['end_odometer']]);
        }

        // Update driver status
        $trip->driver()->update(['status' => 'available']);

        ActivityLogger::log('updated', $trip, "Completed delivery trip {$trip->trip_number}");

        return redirect()->route('delivery-trips.show', $trip->id)
            ->with('success', 'Trip completed successfully.');
    }

    /**
     * Cancel a trip
     */
    public function cancel(Request $request, $id)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($trip->status === 'completed') {
            return back()->with('error', 'Completed trips cannot be cancelled.');
        }

        $trip->update(['status' => 'cancelled']);

        // Update driver status if on duty
        if ($trip->driver && $trip->driver->status === 'on_duty') {
            $trip->driver()->update(['status' => 'available']);
        }

        ActivityLogger::log('updated', $trip, "Cancelled delivery trip {$trip->trip_number}");

        return redirect()->route('delivery-trips.show', $trip->id)
            ->with('success', 'Trip cancelled successfully.');
    }

    /**
     * Update item delivery status
     */
    public function updateItemStatus(Request $request, $tripId, $itemId)
    {
        $trip = DeliveryTrip::where('company_id', auth()->user()->company_id)->findOrFail($tripId);
        $item = DeliveryTripItem::where('id', $itemId)->where('trip_id', $tripId)->firstOrFail();

        $validated = $request->validate([
            'status' => 'required|in:delivered,failed,rescheduled',
            'recipient_name' => 'nullable|string|max:255',
            'recipient_contact' => 'nullable|string|max:20',
            'delivery_notes' => 'nullable|string',
            'failure_reason' => 'nullable|required_if:status,failed|string',
        ]);

        $item->update([
            'status' => $validated['status'],
            'delivery_time' => $validated['status'] === 'delivered' ? now() : null,
            'recipient_name' => $validated['recipient_name'] ?? null,
            'recipient_contact' => $validated['recipient_contact'] ?? null,
            'delivery_notes' => $validated['delivery_notes'] ?? null,
            'failure_reason' => $validated['failure_reason'] ?? null,
        ]);

        // Update delivery challan status if linked
        if ($item->delivery_challan_id && $validated['status'] === 'delivered') {
            DeliveryChallan::where('id', $item->delivery_challan_id)->update(['status' => 'delivered']);
        }

        return redirect()->route('delivery-trips.show', $trip->id)
            ->with('success', 'Delivery status updated successfully.');
    }
}