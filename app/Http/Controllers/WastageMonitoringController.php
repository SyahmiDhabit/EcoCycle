<?php

namespace App\Http\Controllers;

use App\Models\BusinessNotification;
use App\Models\InventoryItem;
use App\Models\User;
use App\Models\WasteRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WastageMonitoringController extends Controller
{
    private function checkApproved(): void
    {
        abort_unless(Auth::user()->account_status === 'approved', 403, 'Your business application must be approved first.');
    }

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $business */
        $business = Auth::user();
        if ($business->account_status !== 'approved') {
            return redirect()->route('business.dashboard');
        }

        $query = WasteRecord::where('business_id', $business->id)->with('inventoryItem')->latest('recorded_at');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('material_name', 'like', "%{$search}%")
                  ->orWhere('waste_type', 'like', "%{$search}%")
                  ->orWhere('facility_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($type = $request->input('waste_type')) {
            $query->where('waste_type', $type);
        }

        $records = $query->paginate(15)->withQueryString();

        // Load company records for the category filter and inventory availability
        $allRecords = WasteRecord::where('business_id', $business->id)->get();
        // Categories list for filter
        $categories = $allRecords->pluck('waste_type')->unique()->filter()->values();

        // Non-reusable inventory items ready for quick logging
        $notReusableInventory = $business->inventoryItems()
            ->where('reusability', 'not_reusable')
            ->orderBy('name')
            ->get();

        return view('business.waste.index', [
            'business' => $business,
            'records' => $records,
            'categories' => $categories,
            'notReusableInventory' => $notReusableInventory,
            'loggedInventoryIds' => $allRecords->pluck('inventory_item_id')->filter()->flip(),
            'selectedStatus' => $status,
            'selectedCategory' => $type,
            'search' => $search,
        ]);
    }

    public function showReport(WasteRecord $record): View
    {
        $this->checkApproved();
        abort_unless($record->business_id === Auth::id(), 403);

        return view('business.waste.report', ['record' => $record, 'business' => Auth::user()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();

        $validated = $request->validate([
            'inventory_item_id' => ['nullable', 'exists:item,id'],
            'material_name' => ['required', 'string', 'max:255'],
            'waste_type' => ['required', 'string', 'max:60'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:in_storage,scheduled_pickup,sent_to_facility,recycled,composted'],
            'facility_name' => ['nullable', 'string', 'max:150'],
            'facility_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'facility_payment_rm' => ['required_if:status,sent_to_facility,recycled,composted', 'nullable', 'decimal:0,2', 'between:0,99999999.99'],
            'recorded_at' => ['required', 'date'],
        ]);

        $isDiverted = in_array($validated['status'], ['sent_to_facility', 'recycled', 'composted']);

        (new WasteRecord)->getConnection()->transaction(function () use ($validated, $business, $isDiverted): void {
            if (isset($validated['inventory_item_id'])) {
                $item = $business->inventoryItems()->where('reusability', 'not_reusable')
                    ->lockForUpdate()->find($validated['inventory_item_id']);

                if ($item === null || WasteRecord::where('business_id', $business->id)->where('inventory_item_id', $item->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'inventory_item_id' => $item === null
                            ? 'Choose a non-reusable item from your inventory.'
                            : 'This item already has a record in Waste Monitoring.',
                    ]);
                }
            }

            WasteRecord::create([
                'business_id' => $business->id,
                'inventory_item_id' => $validated['inventory_item_id'] ?? null,
                'material_name' => $validated['material_name'],
                'waste_type' => $validated['waste_type'],
                'quantity' => $validated['quantity'],
                'unit' => $validated['unit'],
                'status' => $validated['status'],
                'facility_name' => $validated['facility_name'] ?? null,
                'facility_location' => $validated['facility_location'] ?? null,
                'is_diverted' => $isDiverted,
                'notes' => $validated['notes'] ?? null,
                'facility_payment_rm' => $validated['facility_payment_rm'] ?? null,
                'recorded_at' => $validated['recorded_at'],
            ]);
        });

        BusinessNotification::send(
            $business->id,
            'Wastage Record Logged',
            "Recorded {$validated['quantity']} {$validated['unit']} of {$validated['material_name']} under status: {$validated['status']}.",
            '/business/waste-monitoring'
        );

        return redirect()->route('business.waste.index')->with('status', 'Wastage entry successfully recorded.');
    }

    public function updateStatus(Request $request, WasteRecord $record): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();
        abort_unless($record->business_id === $business->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:in_storage,scheduled_pickup,sent_to_facility,recycled,composted'],
            'facility_name' => ['nullable', 'string', 'max:150'],
            'facility_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'facility_payment_rm' => ['exclude_unless:status,sent_to_facility', 'required', 'nullable', 'decimal:0,2', 'between:0,99999999.99'],
        ]);

        $record->getConnection()->transaction(function () use ($record, $validated): void {
            $record = WasteRecord::query()->lockForUpdate()->findOrFail($record->id);
            abort_if($record->isFinalized(), 409, 'Completed waste records are view-only.');
            if (isset($validated['facility_payment_rm'])) {
                $record->facility_payment_rm = $validated['facility_payment_rm'];
            }

            $record->status = $validated['status'];
            if (!empty($validated['facility_name'])) {
                $record->facility_name = $validated['facility_name'];
            }
            if (!empty($validated['facility_location'])) {
                $record->facility_location = $validated['facility_location'];
            }
            if (!empty($validated['notes'])) {
                $record->notes = $validated['notes'];
            }
            $record->is_diverted = in_array($validated['status'], ['sent_to_facility', 'recycled', 'composted']);
            $record->save();
        });

        return redirect()->route('business.waste.index')
            ->with('status', 'Status updated to: '.WasteRecord::statusLabel($validated['status']));
    }

    public function logFromInventory(Request $request, InventoryItem $item): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();
        abort_unless($item->business_id === $business->id, 403);

        if ($request->boolean('log_only')) {
            abort_unless($item->reusability === 'not_reusable', 422);

            $item->getConnection()->transaction(function () use ($item, $business): void {
                $lockedItem = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);
                abort_unless($lockedItem->reusability === 'not_reusable' && $lockedItem->quantity > 0, 422);

                WasteRecord::firstOrCreate([
                    'business_id' => $business->id,
                    'inventory_item_id' => $lockedItem->id,
                ], [
                    'material_name' => $lockedItem->name,
                    'waste_type' => $lockedItem->category,
                    'quantity' => $lockedItem->quantity,
                    'unit' => $lockedItem->unit,
                    'status' => 'in_storage',
                    'is_diverted' => false,
                    'recorded_at' => now(\App\Services\MalaysiaTimeFormatter::TIMEZONE)->toDateString(),
                ]);
            });

            return redirect()->route('business.waste.index')->with('status', 'Inventory item logged in Waste Monitoring.');
        }

        $qty = (float) $request->input('quantity', $item->quantity);
        $facilityName = $request->input('facility_name', 'Licensed Recovery Facility');
        $facilityLocation = $request->input('facility_location', $business->state ?: 'Selangor');

        WasteRecord::create([
            'business_id' => $business->id,
            'inventory_item_id' => $item->id,
            'material_name' => $item->name,
            'waste_type' => $item->category,
            'quantity' => $qty,
            'unit' => $item->unit,
            'status' => 'scheduled_pickup',
            'facility_name' => $facilityName,
            'facility_location' => $facilityLocation,
            'is_diverted' => true,
            'notes' => 'Imported from internal inventory scrap tracker.',
            'recorded_at' => now(\App\Services\MalaysiaTimeFormatter::TIMEZONE)->toDateString(),
        ]);

        BusinessNotification::send(
            $business->id,
            'Item Routed to Wastage Monitoring',
            "{$item->name} has been routed to Wastage Monitoring for scheduled recovery.",
            '/business/waste-monitoring'
        );

        return redirect()->route('business.waste.index')->with('status', "'{$item->name}' has been routed to Wastage Monitoring.");
    }

    public function destroy(WasteRecord $record): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();
        abort_unless($record->business_id === $business->id, 403);

        $record->getConnection()->transaction(function () use ($record): void {
            $record = WasteRecord::query()->lockForUpdate()->findOrFail($record->id);
            abort_if($record->isFinalized(), 409, 'Completed waste records are view-only.');
            $record->delete();
        });

        return redirect()->route('business.waste.index')->with('status', 'Wastage record removed.');
    }
}
