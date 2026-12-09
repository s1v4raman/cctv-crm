<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationPerItemTaxTest extends TestCase
{
    use RefreshDatabase;

    private function createLead(): Lead
    {
        return Lead::create([
            'customer_name' => 'Test Customer',
            'phone' => '9876543210',
            'email' => 'customer@example.com',
            'address' => 'Chennai',
            'status' => 'new',
        ]);
    }

    public function test_create_quotation_page_shows_per_item_gst_column_with_18_percent_default(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lead = $this->createLead();

        $response = $this->actingAs($admin)->get(route('quotations.create', $lead));

        $response->assertOk();
        $response->assertSee('GST / Tax (%)');
        $response->assertSee('items[0][tax_percent]', false);
        $response->assertSee('value="18"', false);
    }

    public function test_quotation_stores_and_calculates_per_product_tax_percentages(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $lead = $this->createLead();

        $response = $this->actingAs($staff)->post(route('quotations.store', $lead), [
            'quotation_date' => now()->format('Y-m-d'),
            'valid_until' => now()->addDays(15)->format('Y-m-d'),
            'tax_percent' => 18,
            'discount' => 0,
            'items' => [
                [
                    'item_name' => '4MP IP Dome Camera',
                    'description' => 'Outdoor',
                    'quantity' => 4,
                    'unit' => 'Nos',
                    'unit_price' => 2500,
                    'tax_percent' => 18,
                ],
                [
                    'item_name' => 'CAT6 Cable & Setup',
                    'description' => 'Service',
                    'quantity' => 1,
                    'unit' => 'Job',
                    'unit_price' => 1500,
                    'tax_percent' => 12,
                ],
            ],
        ]);

        $response->assertRedirect();

        $quotation = Quotation::with('items')->latest('id')->first();
        $this->assertNotNull($quotation);
        $this->assertCount(2, $quotation->items);

        // Subtotal = 10000 + 1500 = 11500
        // Tax = (10000 * 0.18) + (1500 * 0.12) = 1800 + 180 = 1980
        // Grand Total = 11500 + 1980 = 13480
        $this->assertEquals(11500.00, (float) $quotation->subtotal);
        $this->assertEquals(1980.00, (float) $quotation->tax_amount);
        $this->assertEquals(13480.00, (float) $quotation->total);
        $this->assertEquals(18.00, (float) $quotation->items[0]->tax_percent);
        $this->assertEquals(12.00, (float) $quotation->items[1]->tax_percent);
    }

    public function test_single_product_tax_percentage_can_be_modified_via_update_and_update_pricing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lead = $this->createLead();

        $this->actingAs($admin)->post(route('quotations.store', $lead), [
            'quotation_date' => now()->format('Y-m-d'),
            'tax_percent' => 18,
            'discount' => 0,
            'items' => [
                [
                    'item_name' => 'NVR 8CH',
                    'quantity' => 1,
                    'unit' => 'Nos',
                    'unit_price' => 10000,
                    'tax_percent' => 18,
                ],
                [
                    'item_name' => 'Installation',
                    'quantity' => 1,
                    'unit' => 'Job',
                    'unit_price' => 2000,
                    'tax_percent' => 18,
                ],
            ],
        ]);

        $quotation = Quotation::with('items')->latest('id')->first();
        $this->assertEquals(2160.00, (float) $quotation->tax_amount);

        // Modify only the second item's tax to 5% via updatePricing
        $this->actingAs($admin)->post(route('quotations.update-pricing', $quotation), [
            'tax_percent' => 18,
            'discount' => 0,
            'items' => [
                [
                    'id' => $quotation->items[0]->id,
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'tax_percent' => 18,
                ],
                [
                    'id' => $quotation->items[1]->id,
                    'quantity' => 1,
                    'unit_price' => 2000,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect();

        $quotation->refresh();
        // Tax = (10000 * 0.18) + (2000 * 0.05) = 1800 + 100 = 1900
        $this->assertEquals(1900.00, (float) $quotation->tax_amount);
        $this->assertEquals(13900.00, (float) $quotation->total);
        $this->assertEquals(5.00, (float) $quotation->items()->find($quotation->items[1]->id)->tax_percent);

        // Modify first item's tax to 28% via full update
        $this->actingAs($admin)->put(route('quotations.update', $quotation), [
            'quotation_date' => now()->format('Y-m-d'),
            'tax_percent' => 18,
            'discount' => 0,
            'items' => [
                [
                    'item_name' => 'NVR 8CH',
                    'quantity' => 1,
                    'unit' => 'Nos',
                    'unit_price' => 10000,
                    'tax_percent' => 28,
                ],
                [
                    'item_name' => 'Installation',
                    'quantity' => 1,
                    'unit' => 'Job',
                    'unit_price' => 2000,
                    'tax_percent' => 5,
                ],
            ],
        ])->assertRedirect();

        $quotation->refresh();
        // Tax = (10000 * 0.28) + (2000 * 0.05) = 2800 + 100 = 2900
        $this->assertEquals(2900.00, (float) $quotation->tax_amount);
        $this->assertEquals(14900.00, (float) $quotation->total);
    }

    public function test_technician_can_also_set_per_item_tax_percent(): void
    {
        $tech = User::factory()->create(['role' => 'technician']);
        $lead = $this->createLead();

        $this->actingAs($tech)->post(route('quotations.store', $lead), [
            'quotation_date' => now()->format('Y-m-d'),
            'tax_percent' => 18,
            'items' => [
                [
                    'item_name' => 'Custom Bracket',
                    'quantity' => 2,
                    'unit' => 'Nos',
                    'unit_price' => 500,
                    'tax_percent' => 12,
                ],
            ],
        ])->assertRedirect();

        $quotation = Quotation::with('items')->latest('id')->first();
        $this->assertEquals(1000.00, (float) $quotation->subtotal);
        $this->assertEquals(120.00, (float) $quotation->tax_amount);
        $this->assertEquals(1120.00, (float) $quotation->total);
    }
}
