<?php

namespace Database\Seeders;

use App\Models\Administrator;
use App\Models\AdminNotification;
use App\Models\BusinessNotification;
use App\Models\BusinessSubscription;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\MarketplaceReview;
use App\Models\MaterialExchange;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Models\WasteRecord;
use App\Services\DemoDatabase;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        DemoDatabase::assertIsolated();
        $password = config('demo.password');
        if (! is_string($password) || strlen($password) < 12) {
            throw new LogicException('Generate local demo credentials using php demo.php.');
        }

        DB::transaction(function () use ($password): void {
            $administrator = Administrator::firstOrCreate(['email' => 'admin@ecocycle.test'], [
                'name' => 'Demo Administrator', 'password' => $password,
            ]);
            $companies = [
                ['seller', 'DEMO GreenLoop Materials', 'Manufacturing & Industrial', 'Melaka', 'approved'],
                ['buyer', 'DEMO Circular Packaging', 'Packaging & Paper Goods', 'Seremban', 'approved'],
                ['timber', 'DEMO Kayu Renew Workshop', 'Furniture & Wood Products', 'Johor Bahru', 'approved'],
                ['textiles', 'DEMO Second Thread Studio', 'Textiles & Apparel', 'Kuala Lumpur', 'approved'],
                ['metal', 'DEMO Alloy Recovery', 'Metal & Fabrication', 'Ipoh', 'approved'],
                ['pending', 'DEMO EcoHarvest Foods', 'Food & Beverage Production', 'Shah Alam', 'pending'],
                ['documents', 'DEMO ReGlass Collective', 'Manufacturing & Industrial', 'George Town', 'pending'],
                ['rejected', 'DEMO Renew Electronics', 'Electronics & Electrical Equipment', 'Kuantan', 'rejected'],
            ];
            $businesses = [];
            foreach ($companies as $index => [$username, $name, $industry, $city, $status]) {
                $business = User::firstOrCreate(['email' => $username.'@ecocycle.test'], [
                    'name' => 'demo_'.$username, 'business_name' => $name,
                    'password' => $password, 'business_registration_number' => 'DEMO-SSM-'.(1000 + $index),
                    'industry' => $industry, 'business_phone' => '010-000-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                    'registered_address' => 'Demo Lot '.($index + 1).', Circular Industry Park',
                    'city' => $city, 'postcode' => '75000', 'state' => $index === 1 ? 'Negeri Sembilan' : 'Melaka',
                    'account_status' => $status, 'terms_accepted_at' => now(),
                    'reviewed_by' => $status === 'pending' ? null : $administrator->id,
                    'reviewed_at' => $status === 'pending' ? null : now()->subDays(4),
                    'review_note' => $status === 'rejected' ? 'DEMO: Please upload an updated registration certificate.' : null,
                    'created_at' => now()->subDays(25 - $index * 3),
                ]);
                $businesses[] = $business;
                AdminNotification::firstOrCreate(['admin_id' => $administrator->id, 'title' => 'DEMO: '.$name], [
                    'business_id' => $business->id, 'type' => 'new_registration',
                    'message' => 'Fictional registration for the local presentation.',
                    'link' => '/admin/dashboard#business-card-'.$business->id, 'is_read' => $index > 4,
                ]);
                BusinessNotification::firstOrCreate(['business_id' => $business->id, 'title' => 'Welcome to the local EcoCycle demo'], [
                    'type' => 'general', 'message' => 'Fictional data. Payments are simulated; emails stay local.',
                    'link' => '/business/reports', 'icon_type' => 'green', 'is_read' => false,
                ]);
                if ($status === 'approved') {
                    $plan = ['premium', 'plus', 'free'][$index % 3];
                    BusinessSubscription::where('business_id', $business->id)->update([
                        'plan_code' => $plan, 'expires_at' => $plan === 'free' ? null : now()->addDays(28),
                        'cycle_starts_at' => now()->startOfMonth(), 'cycle_ends_at' => now()->addMonth()->startOfMonth(),
                    ]);
                    if ($plan !== 'free') {
                        SubscriptionPayment::firstOrCreate(['receipt_number' => 'DEMO-SUB-'.($index + 1)], [
                            'business_id' => $business->id, 'plan_code' => $plan, 'amount' => $plan === 'plus' ? 29 : 59,
                            'status' => 'paid', 'payment_method' => 'demo_simulated', 'paid_at' => now()->subDays(2),
                            'billing_starts_at' => now()->startOfMonth(), 'billing_ends_at' => now()->addMonth()->startOfMonth(),
                        ]);
                    }
                }
            }

            $materials = [
                ['Reclaimed HDPE pellets', 'Plastic', 'kg', 4.5],
                ['Reusable cardboard boxes', 'Paper & Cardboard', 'pcs', 1.8],
                ['Reclaimed timber boards', 'Wood', 'pcs', 12.5],
                ['Cotton fabric offcuts', 'Textile & Fabric', 'kg', 6.2],
                ['Aluminium production offcuts', 'Metal', 'kg', 8.4],
                ['Free reusable pallets', 'Wood', 'pcs', 0],
                ['Borrowable transport crates', 'Packaging Materials', 'pcs', 0],
                ['Glass packaging jars', 'Glass', 'pcs', 2.5],
            ];
            $items = [];
            for ($index = 0; $index < 30; $index++) {
                [$name, $category, $unit, $price] = $materials[$index % count($materials)];
                $owner = $businesses[$index % 5];
                $listingType = $index % 8 === 5 ? 'free' : ($index % 8 === 6 ? 'lend' : 'buy');
                $item = Item::firstOrCreate(['name' => 'DEMO '.$name.' · Lot '.($index + 1), 'business_id' => $owner->id], [
                    'description' => 'Fictional surplus material, inspected and ready for a local demonstration.',
                    'category' => $category, 'quantity' => 80 + $index * 9, 'original_quantity' => 120 + $index * 9,
                    'unit' => $unit, 'price' => $price, 'is_free' => $price === 0,
                    'listing_type' => $listingType, 'reusability' => $index % 6 === 4 ? 'non_reusable' : 'reusable',
                    'condition' => $index % 3 === 0 ? 'New' : 'Used',
                    'location_city' => $owner->city, 'location_state' => $owner->state,
                    'pickup_address' => $owner->registered_address.', '.$owner->city,
                    'status' => $index === 29 ? 'inactive' : 'active',
                    'created_at' => now()->subDays($index % 24),
                ]);
                $items[] = $item;
                if ($item->reusability === 'reusable') {
                    DB::table('marketplace_publications')->updateOrInsert(['original_item_id' => $item->id], [
                        'item_id' => $item->id, 'business_id' => $owner->id, 'published_at' => $item->created_at,
                        'grandfathered' => true, 'created_at' => $item->created_at, 'updated_at' => $item->updated_at,
                    ]);
                }
                WasteRecord::firstOrCreate(['notes' => 'DEMO-WASTE-'.($index + 1)], [
                    'business_id' => $owner->id, 'inventory_item_id' => $item->id,
                    'material_name' => 'DEMO '.$name, 'waste_type' => $category, 'quantity' => 10 + $index * 2,
                    'unit' => 'kg', 'is_diverted' => $index % 5 > 0,
                    'status' => ['in_storage', 'scheduled_pickup', 'sent_to_facility', 'recycled', 'composted'][$index % 5],
                    'facility_name' => 'DEMO Circular Resource Centre', 'facility_location' => 'Melaka',
                    'facility_payment_rm' => $index % 5 >= 3 ? 20 + $index : 0,
                    'recorded_at' => now()->subDays($index % 24), 'created_at' => now()->subDays($index % 24),
                ]);
            }

            for ($index = 0; $index < 36; $index++) {
                $item = $items[$index % 24];
                $seller = User::findOrFail($item->business_id);
                $buyer = $businesses[$index % 5 === 1 ? 0 : 1];
                if ($buyer->id === $seller->id) {
                    $buyer = $businesses[2];
                }
                $delivery = ['completed', 'delivered', 'preparing', 'ready_for_collection', 'in_transit', 'payment_pending', 'cancelled', 'returned', 'confirmed'][$index % 9];
                $free = $item->listing_type !== 'buy' || (float) $item->price === 0.0;
                $paid = ! $free && ! in_array($delivery, ['payment_pending', 'cancelled'], true);
                $paymentStatus = $free ? 'free' : ($paid ? 'paid' : ($delivery === 'cancelled' ? 'cancelled' : 'pending'));
                $date = $index < 18 ? now()->subDays($index % 6) : now()->subMonths(intdiv($index - 18, 3) + 1)->startOfMonth()->addDays(5);
                $subtotal = round(5 * (float) $item->price, 2);
                $fee = round($subtotal * .03, 2);
                $total = round($subtotal + $fee, 2);
                $order = MaterialExchange::firstOrCreate(['order_reference' => sprintf('DEMO-ORD-%03d', $index + 1)], [
                    'item_id' => $item->id, 'provider_business_id' => $seller->id, 'requester_business_id' => $buyer->id,
                    'item_name' => $item->name, 'seller_business_name' => $seller->business_name, 'buyer_business_name' => $buyer->business_name,
                    'listing_type' => $item->listing_type, 'quantity' => 5, 'unit' => $item->unit,
                    'unit_price' => $item->price, 'total_price' => $subtotal,
                    'collection_address' => $item->pickup_address, 'fulfillment_method' => $index % 2 ? 'delivery' : 'collection',
                    'delivery_status' => $delivery, 'status' => $delivery === 'cancelled' ? 'cancelled' : (in_array($delivery, ['completed', 'returned'], true) ? 'completed' : 'accepted'),
                    'payment_status' => $paymentStatus, 'payment_reference' => 'DEMO-SIMULATED-'.($index + 1),
                    'paid_at' => $paid ? $date : null, 'completed_at' => $delivery === 'completed' ? $date : null,
                    'borrowed_returned_at' => $delivery === 'returned' ? $date : null,
                    'notes' => 'DEMO ONLY: fictional order and simulated payment; no Stripe verification.',
                    'created_at' => $date, 'updated_at' => $date,
                ]);
                $payment = Payment::firstOrCreate(['material_exchange_id' => $order->id], [
                    'buyer_business_id' => $buyer->id, 'seller_business_id' => $seller->id,
                    'currency' => 'myr', 'amount' => $total, 'material_subtotal' => $subtotal,
                    'platform_fee_rate' => 3, 'platform_fee_amount' => $fee,
                    'status' => $paymentStatus, 'paid_at' => $paid ? $date : null, 'created_at' => $date,
                ]);
                foreach (array_unique(['payment_pending', $delivery]) as $step => $status) {
                    OrderStatusHistory::firstOrCreate(['material_exchange_id' => $order->id, 'status' => $status], [
                        'note' => 'DEMO: simulated status history.', 'updated_by_business_id' => $seller->id,
                        'created_at' => $date->copy()->addMinutes($step * 30),
                    ]);
                }
                if ($paid || $free) {
                    Invoice::firstOrCreate(['invoice_number' => sprintf('DEMO-INV-%03d', $index + 1)], [
                        'material_exchange_id' => $order->id, 'payment_id' => $payment->id,
                        'seller_business_id' => $seller->id, 'buyer_business_id' => $buyer->id,
                        'buyer_business_name' => $buyer->business_name, 'seller_business_name' => $seller->business_name,
                        'seller_address' => $seller->registered_address, 'seller_contact' => $seller->email, 'buyer_contact' => $buyer->email,
                        'item_name' => $item->name, 'quantity' => 5, 'unit' => $item->unit, 'unit_price' => $item->price,
                        'material_subtotal' => $subtotal, 'platform_fee_rate' => 3, 'platform_fee_amount' => $fee,
                        'total_amount' => $total, 'currency' => 'myr', 'pickup_address' => $item->pickup_address,
                        'payment_status' => $paymentStatus, 'payment_reference' => 'DEMO-SIMULATED-NOT-STRIPE',
                        'issued_at' => $date, 'created_at' => $date,
                    ]);
                }
                if (in_array($delivery, ['completed', 'delivered', 'returned'], true)) {
                    MarketplaceReview::firstOrCreate(['material_exchange_id' => $order->id], [
                        'item_id' => $item->id, 'seller_business_id' => $seller->id, 'reviewer_business_id' => $buyer->id,
                        'rating' => 3 + $index % 3, 'comment' => 'DEMO: Quality matched the listing. Collection was well organised.',
                        'exchange_type' => $item->listing_type, 'created_at' => $date,
                    ]);
                }
            }
        });
    }
}
