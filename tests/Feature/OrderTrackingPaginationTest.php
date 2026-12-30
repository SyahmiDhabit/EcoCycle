<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\MaterialExchange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderTrackingPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \LogicException('Pagination tests require isolated in-memory SQLite.');
        }
    }

    /** @return array<string, array{string}> */
    public static function orderTabs(): array
    {
        return ['buyer purchases' => ['purchases'], 'seller sales' => ['sales']];
    }

    #[DataProvider('orderTabs')]
    public function test_order_pagination_bounds_its_icons_and_preserves_tab_and_status_filters(string $tab): void
    {
        $this->freezeTime();
        $seller = User::factory()->create(['account_status' => 'approved']);
        $buyer = User::factory()->create(['account_status' => 'approved']);
        $item = Item::create(['business_id' => $seller->id, 'name' => 'Pagination stock', 'category' => 'Paper',
            'quantity' => 50, 'unit' => 'pcs', 'price' => 0, 'listing_type' => 'free', 'reusability' => 'reusable', 'status' => 'active']);
        for ($index = 0; $index < 18; $index++) {
            MaterialExchange::create(['item_id' => $item->id, 'provider_business_id' => $seller->id, 'requester_business_id' => $buyer->id,
                'order_reference' => $index === 17 ? 'EXCLUDED-BY-STATUS' : 'PAGINATION-'.$index,
                'quantity' => 1, 'unit' => 'pcs', 'unit_price' => 0, 'total_price' => 0, 'listing_type' => 'free',
                'payment_status' => 'free', 'status' => 'confirmed', 'delivery_status' => $index === 17 ? 'preparing' : 'confirmed']);
        }
        $this->actingAs($tab === 'sales' ? $seller : $buyer);

        $response = $this->get(route('business.orders.index', ['tab' => $tab, 'delivery_status' => 'confirmed']));

        $response->assertOk()->assertDontSee('EXCLUDED-BY-STATUS');
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $navigation = '//nav[@class="orders-pagination"]';
        $this->assertSame(1, $xpath->query($navigation)->length);
        $this->assertSame(1, $xpath->query($navigation.'//*[@aria-current="page"]')->length);
        foreach ($xpath->query($navigation.'//svg') as $icon) {
            $this->assertSame('16', $icon->getAttribute('width'));
            $this->assertSame('16', $icon->getAttribute('height'));
        }
        $next = $xpath->query($navigation.'//a[@rel="next"]')->item(0)->getAttribute('href');
        parse_str(parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame(['tab' => $tab, 'delivery_status' => 'confirmed', 'page' => '2'], $query);
        $second = $this->get($next)->assertOk()->assertDontSee('EXCLUDED-BY-STATUS');
        $this->assertSame(17, $second->viewData('orders')->total());
        $this->assertSame(2, $second->viewData('orders')->count());
        $this->assertSame(2, $second->viewData('orders')->currentPage());
    }

    public function test_an_empty_order_list_does_not_display_pagination_controls(): void
    {
        $this->actingAs(User::factory()->create(['account_status' => 'approved']))
            ->get(route('business.orders.index'))->assertOk()->assertDontSee('class="orders-pagination"', false);
    }
}
