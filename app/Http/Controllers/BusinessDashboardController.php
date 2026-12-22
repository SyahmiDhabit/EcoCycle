<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\BusinessSubscription;
use App\Models\InventoryItem;
use App\Models\MarketplaceReview;
use App\Models\MarketplacePublication;
use App\Models\MaterialExchange;
use App\Models\WasteRecord;
use App\Services\MalaysiaTimeFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BusinessDashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        return $this->index($request);
    }

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User|null $business */
        $business = Auth::guard('web')->user() ?: Auth::user();

        if (! $business) {
            if (Auth::guard('admin')->check()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('login');
        }

        if ($business->account_status !== 'approved') {
            return redirect()->route('business.pending');
        }

        $inventory = InventoryItem::query()->where('business_id', $business->id)
            ->get(['id', 'title', 'name', 'reusability', 'status', 'created_at', 'updated_at']);
        $orders = MaterialExchange::query()
            ->where(function ($query) use ($business): void {
                $query->where('provider_business_id', $business->id)
                    ->orWhere('requester_business_id', $business->id);
            })
            ->get(['id', 'provider_business_id', 'requester_business_id', 'item_name', 'listing_type', 'status', 'delivery_status', 'payment_status', 'total_price', 'created_at', 'updated_at', 'completed_at', 'paid_at']);
        $wasteRecords = WasteRecord::query()->where('business_id', $business->id)
            ->latest()->get(['id', 'material_name', 'created_at', 'updated_at']);
        $publications = MarketplacePublication::query()->with('item:id,title,name')
            ->where('business_id', $business->id)->where('grandfathered', false)
            ->latest('published_at')->limit(5)->get();
        $reviews = MarketplaceReview::query()->fromItemBuyers()
            ->where('seller_business_id', $business->id)->latest()->get(['id', 'rating', 'comment', 'created_at']);
        $subscription = BusinessSubscription::query()->with('plan')
            ->where('business_id', $business->id)->first();

        $completedOrders = $orders->filter(fn (MaterialExchange $order): bool =>
            $order->normalizedPaymentStatus() === 'paid'
            && ! in_array(strtolower((string) $order->status), ['cancelled', 'refunded', 'failed'], true)
        );
        $sales = $completedOrders->filter(fn (MaterialExchange $order): bool => $order->provider_business_id === $business->id);
        $purchases = $completedOrders->filter(fn (MaterialExchange $order): bool => $order->requester_business_id === $business->id);
        $months = collect(range(5, 0))->map(fn (int $offset): CarbonImmutable => CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE)->startOfMonth()->subMonths($offset));
        $monthlyTransactions = $months->map(function (CarbonImmutable $month) use ($sales, $purchases): array {
            $inMonth = fn (MaterialExchange $order): bool => ($order->paid_at ?? $order->completed_at ?? $order->updated_at)?->timezone(MalaysiaTimeFormatter::TIMEZONE)->format('Y-m') === $month->format('Y-m');

            return [
                'label' => $month->format('M Y'),
                'sales' => round((float) $sales->filter($inMonth)->sum('total_price'), 2),
                'purchases' => round((float) $purchases->filter($inMonth)->sum('total_price'), 2),
            ];
        })->all();
        $orderStatuses = $orders->countBy(fn (MaterialExchange $order): string => $order->delivery_status ?: ($order->status ?: 'pending'))->all();
        $activities = collect()
            ->concat($inventory->map(fn (InventoryItem $item): array => ['label' => 'Inventory added', 'detail' => $item->title ?: $item->name, 'at' => $item->created_at]))
            ->concat($publications->map(fn (MarketplacePublication $publication): array => ['label' => 'Material published', 'detail' => $publication->item?->title ?: 'Marketplace material', 'at' => $publication->published_at]))
            ->concat($orders->map(fn (MaterialExchange $order): array => ['label' => 'Order updated', 'detail' => $order->item_name ?: 'Material order', 'at' => $order->updated_at, 'status' => $order->delivery_status ?: ($order->status ?: 'pending')]))
            ->concat($wasteRecords->map(fn (WasteRecord $record): array => ['label' => 'Waste record updated', 'detail' => $record->material_name, 'at' => $record->updated_at]))
            ->filter(fn (array $activity): bool => $activity['at'] !== null)
            ->sortByDesc('at')->take(5)->values()->all();
        $overview = [
            'sales_rm' => round((float) $sales->sum('total_price'), 2),
            'inventory_count' => $inventory->count(),
            'order_count' => $orders->count(),
            'waste_count' => $inventory->where('reusability', 'not_reusable')->count(),
            'reusable_count' => $inventory->where('reusability', 'reusable')->count(),
            'monthly_transactions' => $monthlyTransactions,
            'order_statuses' => $orderStatuses,
            'subscription' => $subscription,
            'activities' => $activities,
            'review_count' => $reviews->count(),
            'average_rating' => $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null,
            'latest_review' => $reviews->first(),
        ];

        // Fetch approved businesses from database (other than current business)
        // Eager-loading active marketplace listings and inventory items
        $dbApprovedUsers = User::query()
            ->where('account_status', 'approved')
            ->where('id', '!=', $business->id)
            ->with(['marketplaceListings' => function ($q) {
                $q->where('status', 'active')
                    ->where('quantity', '>', 0)
                    ->where('reusability', 'reusable');
            }])
            ->with('inventoryItems')
            ->latest()
            ->get();

        $businesses = [];
        $industriesMap = [];
        $locationsMap = [];
        $materialsMap = [];

        foreach ($dbApprovedUsers as $u) {
            if (! empty($u->industry)) {
                $industriesMap[$u->industry] = true;
            }
            if (! empty($u->state)) {
                $locationsMap[$u->state] = true;
            }

            $listings = $u->marketplaceListings;
            $invItems = $u->inventoryItems;

            $cats = $listings->pluck('category')->merge($invItems->pluck('category'))->unique()->filter()->values()->all();
            foreach ($cats as $cat) {
                $materialsMap[$cat] = true;
            }

            $materialsStr = ! empty($cats) ? implode(' · ', array_slice($cats, 0, 3)) : ($u->industry ?: 'Materials on request');

            // Find image if available from profile_image, listings, or profile doc
            $image = null;
            if (! empty($u->profile_image)) {
                $image = $u->profile_image_url;
            } else {
                $firstWithImage = $listings->firstWhere('image_path', '!=', null);
                if ($firstWithImage && ! empty($firstWithImage->image_path)) {
                    $image = $firstWithImage->image_path;
                } elseif (! empty($u->ssm_profile_path) && preg_match('/\.(jpg|jpeg|png|webp)$/i', $u->ssm_profile_path)) {
                    $image = '/business/application/documents/profile';
                }
            }

            $locationParts = array_filter([$u->city, $u->state]);
            $locationStr = ! empty($locationParts) ? implode(', ', $locationParts) : 'Malaysia';

            $formattedListings = $listings->map(function ($l) {
                return [
                    'id' => $l->id,
                    'title' => $l->title,
                    'description' => $l->description,
                    'category' => $l->category,
                    'quantity' => (float) $l->quantity,
                    'unit' => $l->unit,
                    'price' => $l->price ? number_format((float) $l->price, 2) : '0.00',
                    'is_free' => (bool) $l->is_free,
                    'condition' => $l->condition ?: 'Good surplus',
                    'image' => $l->image_path ?: null,
                ];
            })->values()->all();

            $businesses[] = [
                'id' => $u->id,
                'business_name' => $u->business_name ?: $u->name,
                'name' => $u->name,
                'industry' => $u->industry ?: 'Not specified',
                'city' => $u->city ?: '',
                'state' => $u->state ?: '',
                'location' => $locationStr,
                'registered_address' => $u->registered_address ?: 'Not specified',
                'description' => $u->registered_address ? ('Registered facility in '.$locationStr.'.') : 'Verified EcoCycle partner.',
                'materials' => $materialsStr,
                'listings_count' => $listings->count(),
                'image' => $image,
                'registration_no' => $u->business_registration_number ?: 'Verified on SSM',
                'phone' => $u->business_phone ?: 'Not provided',
                'email' => $u->email,
                'listings' => $formattedListings,
            ];
        }

        $availableIndustries = array_keys($industriesMap);
        sort($availableIndustries);
        $availableLocations = array_keys($locationsMap);
        sort($availableLocations);
        $availableMaterials = array_keys($materialsMap);
        sort($availableMaterials);

        return view('business.dashboard', [
            'business' => $business,
            'overview' => $overview,
            'approvedCount' => count($businesses),
            'businesses' => $businesses,
            'availableIndustries' => $availableIndustries,
            'availableLocations' => $availableLocations,
            'availableMaterials' => $availableMaterials,
        ]);
    }

    public function show(User $company): View
    {
        /** @var User $business */
        $business = Auth::user();

        if ($business->account_status !== 'approved') {
            return redirect()->route('business.pending');
        }

        abort_unless($company->account_status === 'approved', 404, 'Business profile not found.');

        $company->load([
            'marketplaceListings' => function ($q) {
                $q->where('status', 'active')
                    ->where('quantity', '>', 0)
                    ->where('reusability', 'reusable')
                    ->latest();
            },
            'inventoryItems',
        ]);

        return view('business.directory.show', [
            'business' => $business,
            'company' => $company,
            'listings' => $company->marketplaceListings,
        ]);
    }
}
