<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcceptedQuotationLineItemsEditTest extends TestCase
{
    use RefreshDatabase;

    private function createAcceptedQuotation(User $admin): Quotation
    {
        $lead = Lead::create([
            'customer_name' => 'Apex Security Client',
            'phone' => '9876543210',
            'email' => 'client@example.com',
            'status' => 'won',
        ]);

        $quotation = Quotation::create([
            'lead_id' => $lead->id,
            'quotation_no' => 'PITS/QUOT/26-27/701',
            'quotation_date' => now()->toDateString(),
            'status' => 'accepted',
            'tax_percent' => 18,
            'discount' => 0,
            'created_by' => $admin->id,
        ]);

        $quotation->items()->create([
            'item_name' => 'CP-PLUS 2.4 MP Full Camera',
            'quantity' => 2,
            'unit' => 'Nos',
            'unit_price' => 3000,
            'tax_percent' => 18,
            'total' => 6000,
            'hsn_code' => '8525',
        ]);

        $quotation->recalculateTotals();

        return $quotation->fresh('items');
    }

    public function test_accepted_quotation_show_displays_edit_and_add_buttons(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $quotation = $this->createAcceptedQuotation($admin);

        $response = $this->actingAs($admin)->get(route('quotations.show', $quotation));

        $response->assertOk();
        $response->assertSee('+ Add Product to Catalog');
        $response->assertSee('+ Add Item');
        $response->assertSee('Update Items & Recalculate');
        $response->assertSee(route('quotations.edit', $quotation));
    }

    public function test_accepted_quotation_can_be_opened_in_edit_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $quotation = $this->createAcceptedQuotation($admin);

        $response = $this->actingAs($admin)->get(route('quotations.edit', $quotation));

        $response->assertOk();
        $response->assertSee('Add Product to Catalog');
        $response->assertSee('Add Item');
    }

    public function test_accepted_quotation_items_can_be_edited_added_and_removed_via_update_pricing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $quotation = $this->createAcceptedQuotation($admin);
        $existingItem = $quotation->items->first();

        $extraItem = $quotation->items()->create([
            'item_name' => 'Old Cable Roll',
            'quantity' => 1,
            'unit' => 'Box',
            'unit_price' => 2000,
            'tax_percent' => 18,
            'total' => 2000,
            'hsn_code' => '8544',
        ]);

        $catalogProduct = Product::create([
            'name' => 'Network Video Recorder 8-CH',
            'sku' => 'NVR-8CH-01',
            'category' => 'nvr',
            'unit' => 'Nos',
            'unit_price' => 10000,
            'hsn_code' => '8525',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('quotations.update-pricing', $quotation), [
            'tax_percent' => 18,
            'discount' => 0,
            'items' => [
                [
                    'id' => $existingItem->id,
                    'item_name' => 'CP-PLUS 2.4 MP Full Camera (Updated)',
                    'description' => '3.6mm Lens',
                    'hsn_code' => '8525',
                    'quantity' => 3,
                    'unit' => 'Nos',
                    'unit_price' => 3500,
                    'tax_percent' => 18,
                ],
                [
                    'id' => $extraItem->id,
                    '_delete' => 1,
                ],
                [
                    'product_id' => $catalogProduct->id,
                    'item_name' => $catalogProduct->name,
                    'description' => '8 Channel NVR',
                    'hsn_code' => '8525',
                    'quantity' => 1,
                    'unit' => 'Nos',
                    'unit_price' => 10000,
                    'tax_percent' => 18,
                ],
            ],
        ]);

        $response->assertRedirect();

        $quotation->refresh()->load('items');
        $this->assertCount(2, $quotation->items);
        $this->assertDatabaseMissing('quotation_items', ['id' => $extraItem->id]);
        $this->assertDatabaseHas('quotation_items', [
            'id' => $existingItem->id,
            'item_name' => 'CP-PLUS 2.4 MP Full Camera (Updated)',
            'quantity' => 3,
            'unit_price' => 3500,
            'total' => 10500,
        ]);
        $this->assertDatabaseHas('quotation_items', [
            'quotation_id' => $quotation->id,
            'product_id' => $catalogProduct->id,
            'item_name' => 'Network Video Recorder 8-CH',
            'total' => 10000,
        ]);

        // Subtotal = 10500 + 10000 = 20500; GST 18% = 3690; Total = 24190
        $this->assertEquals(20500.0, (float) $quotation->subtotal);
        $this->assertEquals(3690.0, (float) $quotation->tax_amount);
        $this->assertEquals(24190.0, (float) $quotation->total);
    }

    public function test_accepted_quotation_item_can_be_deleted_via_destroy_item(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $quotation = $this->createAcceptedQuotation($admin);
        $item = $quotation->items->first();

        $response = $this->actingAs($admin)->delete(route('quotation-items.destroy', $item));

        $response->assertRedirect();
        $this->assertDatabaseMissing('quotation_items', ['id' => $item->id]);
    }
}
