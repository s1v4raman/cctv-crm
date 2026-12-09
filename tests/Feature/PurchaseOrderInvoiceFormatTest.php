<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderInvoiceFormatTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_order_supports_rate_incl_tax_hsn_unit_per_item_gst_and_round_off(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supplier = Supplier::create([
            'name' => 'Chennai IT Wholesale',
            'company_name' => 'Chennai IT Wholesale Pvt Ltd',
            'gst_number' => '33AAAAA0000A1Z5',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-12-08',
            'tax_percent' => 18,
            'shipping_cost' => 0,
            'round_off' => -0.01,
            'items' => [
                [
                    'item_name' => 'TPLINK AC750 RANGE EXTENDER',
                    'sku' => 'S/N 22611LF002140',
                    'hsn_code' => '85176290',
                    'quantity_ordered' => 1,
                    'unit' => 'Nos',
                    'rate_incl_tax' => 2000.01,
                    'unit_cost' => 1694.92,
                    'tax_rate' => 18,
                ],
                [
                    'item_name' => 'FYBER 8CH SMPS',
                    'sku' => 'S/N 20002260805742',
                    'hsn_code' => '85044090',
                    'quantity_ordered' => 1,
                    'unit' => 'Nos',
                    'rate_incl_tax' => 800.00,
                    'unit_cost' => 677.97,
                    'tax_rate' => 18,
                ],
                [
                    'item_name' => 'ZEBRONICS WIRLESS MOUSE',
                    'hsn_code' => '84716040',
                    'quantity_ordered' => 1,
                    'unit' => 'Nos',
                    'rate_incl_tax' => 400.00,
                    'unit_cost' => 338.98,
                    'tax_rate' => 18,
                ],
            ],
        ]);

        $response->assertRedirect();

        $po = PurchaseOrder::with('items')->latest('id')->first();
        $this->assertNotNull($po);
        $this->assertEquals(2711.87, (float) $po->subtotal);
        $this->assertEquals(488.14, (float) $po->tax_amount);
        $this->assertEquals(-0.01, (float) $po->round_off);
        $this->assertEquals(3200.00, (float) $po->total);
        $this->assertEquals('85176290', $po->items[0]->hsn_code);
        $this->assertEquals('Nos', $po->items[0]->unit);
        $this->assertEquals(2000.01, (float) $po->items[0]->rate_incl_tax);

        // Verify show & edit pages render all invoice format columns
        $this->actingAs($admin)->get(route('purchase-orders.show', $po))
            ->assertOk()
            ->assertSee('85176290')
            ->assertSee('Rate (Incl. of Tax)')
            ->assertSee('HSN/SAC')
            ->assertSee('Amount Chargeable (in words)');
    }
}
