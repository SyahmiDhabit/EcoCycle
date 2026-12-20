<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Item;
use App\Models\MarketplaceListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminInventoryController extends Controller
{
    public function index(): View
    {
        return $this->render([
            'companies' => User::query()->withCount(['inventoryItems', 'marketplaceListings'])->orderBy('business_name')->orderBy('id')->paginate(15),
            'company' => null,
        ]);
    }

    public function show(Request $request, User $company): View
    {
        $inventory = Item::query()->where('business_id', $company->id);
        $filter = $request->query('reusability');
        $filter = in_array($filter, ['reusable', 'not_reusable'], true) ? $filter : null;
        $reusabilityGroups = (clone $inventory)->whereIn('reusability', ['reusable', 'not_reusable'])
            ->selectRaw('reusability, COUNT(*) AS item_count')->groupBy('reusability')->pluck('item_count', 'reusability');
        $stockGroups = (clone $inventory)->selectRaw("
            CASE
                WHEN status = 'inactive' THEN 'Unpublished'
                WHEN quantity > 0 THEN 'In stock'
                WHEN status IN ('sold', 'completed') AND (listing_type IS NULL OR listing_type != 'lend') THEN 'Sold out'
                ELSE 'Out of stock'
            END AS stock_group
        ")->selectRaw('COUNT(*) AS item_count')->groupBy('stock_group')->pluck('item_count', 'stock_group');

        return $this->render([
            'company' => $company,
            'stockGroups' => $stockGroups,
            'reusabilityGroups' => $reusabilityGroups,
            'reusabilityFilter' => $filter,
            'items' => $inventory->when($filter, fn (Builder $query): Builder => $query->where('reusability', $filter))->withSum(['exchanges as purchased_quantity' => fn (Builder $query): Builder => $query
                ->where('listing_type', 'buy')
                ->where('payment_status', 'paid')
                ->where(fn (Builder $status): Builder => $status->whereNull('status')->orWhereNotIn('status', ['cancelled', 'declined']))
                ->where(fn (Builder $delivery): Builder => $delivery->whereNull('delivery_status')->orWhere('delivery_status', '!=', 'cancelled'))], 'quantity')
                ->latest()->orderByDesc('id')->paginate(12)->appends($filter ? ['reusability' => $filter] : []),
        ]);
    }

    public function remove(User $company, Item $item): RedirectResponse
    {
        abort_unless((int) $item->business_id === (int) $company->id, 404);

        MarketplaceListing::query()->visibleInMarketplace()
            ->where('business_id', $company->id)->whereKey($item->id)
            ->update(['status' => 'inactive']);

        return redirect()->route('admin.inventory.show', $company)->with('status', 'Item removed from the marketplace.');
    }

    /** @param array<string, mixed> $data */
    private function render(array $data): View
    {
        return view('admin.inventory', [
            ...$data,
            'notifications' => AdminNotification::query()->latest()->take(10)->get(),
            'unreadNotificationsCount' => AdminNotification::query()->where('is_read', false)->count(),
        ]);
    }
}
