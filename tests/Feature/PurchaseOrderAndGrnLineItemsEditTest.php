<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderAndGrnLineItemsEditTest extends TestCase
{
    use RefreshDatabase;

    private function createSupplier(): Supplier
    {
        return Supplier::create([
            'name' => 'Hikvision Distributor',
            'company_name' => 'Hikvision India Pvt Ltd',
            'phone' => '9876543210',
            'is_active' => true,
        ]);
    }

    public function test_admin_and_employee_can_edit_add_and_remove_purchase_order_items(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'staff']);
        $technician = User::factory()->create(['role' => 'technician']);
        $supplier = $this->createSupplier();

        $po = PurchaseOrder::create([
            'po_number' => 'PO/26-27/001',
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'status' => 'approved',
            'tax_percent' => 18,
            'created_by' => $admin->id,
        ]);

        $item1 = $po->items()->create([
            'item_name' => '2MP Dome Camera',
            'unit_cost' => 1000,
            'quantity_ordered' => 2,
            'unit' => 'Nos',
            'total_cost' => 2000,
            'tax_rate' => 18,
        ]);

        $item2 = $po->items()->create([
            'item_name' => 'BNC Connector Pack',
            'unit_cost' => 200,
            'quantity_ordered' => 1,
            'unit' => 'Pack',
            'total_cost' => 200,
            'tax_rate' => 18,
        ]);

        // Employee can see inline buttons & update items
        $showResponse = $this->actingAs($employee)->get(route('purchase-orders.show', $po));
        $showResponse->assertOk();
        $showResponse->assertSee('+ Add Product to Catalog');
        $showResponse->assertSee('+ Add Item');
        $showResponse->assertSee('Update Items & Recalculate');
        $showResponse->assertSee('WhatsApp PO');
        $showResponse->assertSee('Email PO');

        $product = Product::create([
            'name' => '8CH NVR',
            'sku' => 'NVR-8CH',
            'unit' => 'Nos',
            'cost_price' => 5000,
            'unit_price' => 6500,
            'hsn_code' => '8525',
            'is_active' => true,
        ]);

        $updateResponse = $this->actingAs($employee)->post(route('purchase-orders.update-items', $po), [
            'items' => [
                [
                    'id' => $item1->id,
                    'item_name' => '2MP Dome Camera Updated',
                    'hsn_code' => '8525',
                    'quantity_ordered' => 3,
                    'unit' => 'Nos',
                    'unit_cost' => 1200,
                    'tax_rate' => 18,
                ],
                [
                    'id' => $item2->id,
                    '_delete' => 1,
                ],
                [
                    'product_id' => $product->id,
                    'item_name' => $product->name,
                    'sku' => $product->sku,
                    'hsn_code' => '8525',
                    'quantity_ordered' => 1,
                    'unit' => 'Nos',
                    'unit_cost' => 5000,
                    'tax_rate' => 18,
                ],
            ],
        ]);
        $updateResponse->assertRedirect();

        $po->refresh()->load('items');
        $this->assertCount(2, $po->items);
        $this->assertDatabaseMissing('purchase_order_items', ['id' => $item2->id]);
        $this->assertDatabaseHas('purchase_order_items', [
            'id' => $item1->id,
            'item_name' => '2MP Dome Camera Updated',
            'quantity_ordered' => 3,
            'unit_cost' => 1200,
            'total_cost' => 3600,
        ]);

        // Admin can delete an item directly
        $delResponse = $this->actingAs($admin)->delete(route('purchase-order-items.destroy', $item1));
        $delResponse->assertRedirect();
        $this->assertDatabaseMissing('purchase_order_items', ['id' => $item1->id]);

        // Technician is forbidden from updating PO items
        $techResponse = $this->actingAs($technician)->post(route('purchase-orders.update-items', $po), [
            'items' => [],
        ]);
        $techResponse->assertForbidden();
    }

    public function test_admin_and_employee_can_edit_add_and_remove_grn_items(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'staff']);
        $technician = User::factory()->create(['role' => 'technician']);
        $supplier = $this->createSupplier();

        $po = PurchaseOrder::create([
            'po_number' => 'PO/26-27/GRN-1',
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'status' => 'approved',
            'tax_percent' => 18,
            'created_by' => $admin->id,
        ]);

        $grn = GoodsReceipt::create([
            'grn_number' => 'GRN/26-27/001',
            'purchase_order_id' => $po->id,
            'supplier_id' => $supplier->id,
            'received_date' => now()->toDateString(),
            'received_by' => $admin->id,
        ]);

        $item1 = $grn->items()->create([
            'item_name' => 'CAT6 Cable Roll',
            'unit' => 'Box',
            'unit_cost' => 4500,
            'tax_rate' => 18,
            'qty_received' => 2,
            'qty_rejected' => 0,
        ]);

        $item2 = $grn->items()->create([
            'item_name' => 'Damaged Adapter',
            'unit' => 'Nos',
            'unit_cost' => 300,
            'tax_rate' => 18,
            'qty_received' => 1,
            'qty_rejected' => 0,
        ]);

        $showResponse = $this->actingAs($employee)->get(route('goods-receipts.show', $grn));
        $showResponse->assertOk();
        $showResponse->assertSee('+ Add Product to Catalog');
        $showResponse->assertSee('+ Add Item');
        $showResponse->assertSee('Update Items & Recalculate');

        $updateResponse = $this->actingAs($employee)->post(route('goods-receipts.update-items', $grn), [
            'items' => [
                [
                    'id' => $item1->id,
                    'item_name' => 'CAT6 Cable Roll (305m)',
                    'hsn_code' => '8544',
                    'qty_received' => 4,
                    'qty_rejected' => 1,
                    'unit' => 'Box',
                    'unit_cost' => 4800,
                    'tax_rate' => 18,
                ],
                [
                    'id' => $item2->id,
                    '_delete' => 1,
                ],
                [
                    'item_name' => '1TB Surveillance HDD',
                    'hsn_code' => '8471',
                    'qty_received' => 2,
                    'qty_rejected' => 0,
                    'unit' => 'Nos',
                    'unit_cost' => 3800,
                    'tax_rate' => 18,
                ],
            ],
        ]);
        $updateResponse->assertRedirect();

        $grn->refresh()->load('items');
        $this->assertCount(2, $grn->items);
        $this->assertDatabaseMissing('goods_receipt_items', ['id' => $item2->id]);
        $this->assertDatabaseHas('goods_receipt_items', [
            'id' => $item1->id,
            'item_name' => 'CAT6 Cable Roll (305m)',
            'qty_received' => 4,
            'qty_rejected' => 1,
            'unit_cost' => 4800,
        ]);
        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $grn->id,
            'item_name' => '1TB Surveillance HDD',
            'qty_received' => 2,
        ]);

        // Admin can delete a GRN item directly
        $delResponse = $this->actingAs($admin)->delete(route('goods-receipt-items.destroy', $item1));
        $delResponse->assertRedirect();
        $this->assertDatabaseMissing('goods_receipt_items', ['id' => $item1->id]);

        // Technician is forbidden
        $techResponse = $this->actingAs($technician)->post(route('goods-receipts.update-items', $grn), [
            'items' => [],
        ]);
        $techResponse->assertForbidden();
    }

    public function test_admin_and_employee_can_open_dedicated_grn_edit_page_and_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'staff']);
        $technician = User::factory()->create(['role' => 'technician']);
        $supplier = $this->createSupplier();

        $po = PurchaseOrder::create([
            'po_number' => 'PO/26-27/GRN-EDIT',
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'status' => 'approved',
            'tax_percent' => 18,
            'created_by' => $admin->id,
        ]);

        $grn = GoodsReceipt::create([
            'grn_number' => 'GRN/26-27/099',
            'purchase_order_id' => $po->id,
            'supplier_id' => $supplier->id,
            'received_date' => now()->toDateString(),
            'received_by' => $admin->id,
        ]);

        $item = $grn->items()->create([
            'item_name' => 'Bullet Camera 4MP',
            'unit' => 'Nos',
            'unit_cost' => 2500,
            'tax_rate' => 18,
            'qty_received' => 5,
            'qty_rejected' => 0,
        ]);

        $showResponse = $this->actingAs($employee)->get(route('goods-receipts.show', $grn));
        $showResponse->assertOk();
        $showResponse->assertSee(route('goods-receipts.edit', $grn));

        $editResponse = $this->actingAs($employee)->get(route('goods-receipts.edit', $grn));
        $editResponse->assertOk();
        $editResponse->assertSee('Edit GRN #GRN/26-27/099');
        $editResponse->assertSee('+ Add Product to Catalog');
        $editResponse->assertSee('+ Add Item');

        $this->actingAs($technician)->get(route('goods-receipts.edit', $grn))->assertForbidden();

        $patchResponse = $this->actingAs($employee)->patch(route('goods-receipts.update', $grn), [
            'grn_number' => 'GRN/26-27/099',
            'purchase_order_id' => $po->id,
            'received_date' => now()->toDateString(),
            'delivery_note_no' => 'DC-900',
            'invoice_no' => 'INV-900',
            'supplier_mode' => 'existing',
            'supplier_id' => $supplier->id,
            'supplier_name' => $supplier->name,
            'items' => [
                [
                    'id' => $item->id,
                    'item_name' => 'Bullet Camera 4MP (Updated)',
                    'hsn_code' => '8525',
                    'qty_received' => 8,
                    'unit' => 'Nos',
                    'unit_cost' => 2600,
                    'tax_rate' => 18,
                ],
                [
                    'item_name' => 'SMPS 12V 10A',
                    'hsn_code' => '8504',
                    'qty_received' => 2,
                    'unit' => 'Nos',
                    'unit_cost' => 950,
                    'tax_rate' => 18,
                ],
            ],
        ]);

        $patchResponse->assertRedirect(route('goods-receipts.show', $grn));
        $grn->refresh()->load('items');
        $this->assertEquals('DC-900', $grn->delivery_note_no);
        $this->assertCount(2, $grn->items);
        $this->assertDatabaseHas('goods_receipt_items', [
            'id' => $item->id,
            'item_name' => 'Bullet Camera 4MP (Updated)',
            'qty_received' => 8,
            'unit_cost' => 2600,
        ]);
        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $grn->id,
            'item_name' => 'SMPS 12V 10A',
            'qty_received' => 2,
        ]);
    }

    public function test_admin_and_employee_can_view_full_page_po_and_grn_previews(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'staff']);
        $supplier = $this->createSupplier();

        $po = PurchaseOrder::create([
            'po_number' => 'PO/26-27/PREV-1',
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'status' => 'received',
            'tax_percent' => 18,
            'created_by' => $admin->id,
        ]);

        $po->items()->create([
            'item_name' => 'NVR 8CH',
            'unit_cost' => 8000,
            'quantity_ordered' => 1,
            'unit' => 'Nos',
            'total_cost' => 8000,
            'tax_rate' => 18,
        ]);
        $po->recalculateTotals();

        $grn = GoodsReceipt::create([
            'grn_number' => 'GRN/26-27/PREV-1',
            'purchase_order_id' => $po->id,
            'supplier_id' => $supplier->id,
            'received_date' => now()->toDateString(),
            'received_by' => $admin->id,
        ]);

        $grn->items()->create([
            'item_name' => 'NVR 8CH',
            'unit' => 'Nos',
            'unit_cost' => 8000,
            'tax_rate' => 18,
            'qty_received' => 1,
            'qty_rejected' => 0,
        ]);

        $poPreview = $this->actingAs($employee)->get(route('purchase-orders.preview', $po));
        $poPreview->assertOk();
        $poPreview->assertSee('Purchase Order Preview #PO/26-27/PREV-1');
        $poPreview->assertSee(route('purchase-orders.streamPdf', $po));
        $poPreview->assertSee('Full Screen');

        $grnPreview = $this->actingAs($employee)->get(route('goods-receipts.preview', $grn));
        $grnPreview->assertOk();
        $grnPreview->assertSee('GRN Preview #GRN/26-27/PREV-1');
        $grnPreview->assertSee(route('goods-receipts.pdf', $grn));
        $grnPreview->assertSee('Full Screen');
    }
}
