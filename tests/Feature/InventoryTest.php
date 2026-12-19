<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function item(array $overrides = []): InventoryItem
    {
        $this->post('/inventory', $overrides + [
            'name' => 'Berjer', 'code' => 'B-1', 'quantity' => 2, 'purchase_price' => '1.000', 'sale_price' => '', 'currency' => 'EUR',
        ])->assertSessionHasNoErrors();

        return InventoryItem::latest('id')->first();
    }

    public function test_totals_and_search(): void
    {
        $this->item();
        $this->item(['name' => 'Masa', 'code' => 'M-1', 'quantity' => 3, 'purchase_price' => '', 'currency' => 'TRY']);

        $response = $this->get('/inventory')->assertOk();
        $this->assertSame([2, 5, 2000.0], [$response->viewData('kinds'), $response->viewData('quantity'), $response->viewData('value')['EUR']]);

        $this->get('/inventory?q=m-1')->assertSee('Masa')->assertDontSee('Berjer');
    }

    public function test_stock_adjustment_is_logged_and_never_negative(): void
    {
        $item = $this->item(['quantity' => 1]);

        $this->put("/inventory/{$item->id}/stock", ['delta' => -1])->assertSessionHasNoErrors();
        $this->put("/inventory/{$item->id}/stock", ['delta' => -1])->assertSessionHasErrors('delta');

        $this->assertSame(0, $item->fresh()->quantity);
        $this->assertSame(['Adet' => ['1', '0']], ActivityLog::where('action', 'stock')->sole()->changes);
    }

    public function test_code_is_unique_among_existing_items_and_reusable_after_delete(): void
    {
        $item = $this->item();
        $this->post('/inventory', ['name' => 'X', 'code' => 'B-1', 'quantity' => 1, 'currency' => 'EUR'])->assertSessionHasErrors('code');

        $this->delete("/inventory/{$item->id}", ['delete_password' => 'silme-sifresi']);
        $this->assertSoftDeleted($item);
        $this->item();
    }

    public function test_pages_render(): void
    {
        $item = $this->item();
        foreach (['/inventory/new', "/inventory/{$item->id}/edit", '/categories', '/password', '/installments/new'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
