<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\GoodsReceiptSerial;
use App\Models\InstalledEquipment;
use App\Models\IpDevice;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectMaterial;
use App\Models\ProjectMaterialIssue;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RmaClaim;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndCameraLifecycleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'  => 'admin',
            'email' => 'admin@cctvcrm.test',
        ]);

        $this->technician = User::factory()->create([
            'role'  => 'technician',
            'email' => 'tech@cctvcrm.test',
        ]);
    }

    /**
     * Test Stage 1: Product Master Creation in Catalog
     */
    public function test_stage_1_create_product_master_with_pricing_hsn_gst_and_warranty(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'name'                    => 'Hikvision 4MP ColorVu Dome Camera',
            'category'                => 'IP Camera',
            'brand'                   => 'Hikvision',
            'model_no'                => 'DS-2CD2143G2-I',
            'sku'                     => 'DS-2CD2143G2-I',
            'unit'                    => 'Nos',
            'cost_price'              => 3200.00,
            'unit_price'              => 4500.00,
            'hsn_code'                => '852580',
            'tax_rate'                => 18.00,
            'default_warranty_months' => 36,
            'min_stock_alert'         => 5,
            'track_serial'            => 1,
            'is_active'               => 1,
        ]);

        $response->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'sku'                     => 'DS-2CD2143G2-I',
            'name'                    => 'Hikvision 4MP ColorVu Dome Camera',
            'hsn_code'                => '852580',
            'default_warranty_months' => 36,
            'cost_price'              => 3200.00,
            'unit_price'              => 4500.00,
            'track_serial'            => true,
        ]);
    }

    /**
     * Test Stage 2: Stock In via Goods Receipt Note (GRN) with Serial Tracking
     */
    public function test_stage_2_receive_stock_inward_and_increment_warehouse_inventory(): void
    {
        $product = Product::create([
            'name'                    => 'Hikvision 4MP ColorVu Dome Camera',
            'sku'                     => 'DS-2CD2143G2-I',
            'unit_price'              => 4500,
            'cost_price'              => 3200,
            'stock_quantity'          => 0,
            'track_serial'            => true,
            'is_active'               => true,
        ]);

        $supplier = Supplier::create([
            'name'      => 'Hikvision India Central Distributor',
            'phone'     => '7010384088',
            'is_active' => true,
        ]);

        $po = PurchaseOrder::create([
            'po_number'       => 'PO-2026-TEST-001',
            'supplier_id'     => $supplier->id,
            'order_date'      => now(),
            'status'          => 'ordered',
            'payment_status'  => 'unpaid',
            'subtotal'        => 32000,
            'total'           => 37760,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id'        => $product->id,
            'item_name'         => $product->name,
            'quantity_ordered'  => 10,
            'quantity_received' => 0,
            'unit_cost'         => 3200,
            'total_cost'        => 32000,
        ]);

        $serialsText = implode("\n", [
            'HK-DS2143-001', 'HK-DS2143-002', 'HK-DS2143-003', 'HK-DS2143-004', 'HK-DS2143-005',
            'HK-DS2143-006', 'HK-DS2143-007', 'HK-DS2143-008', 'HK-DS2143-009', 'HK-DS2143-010',
        ]);

        $response = $this->actingAs($this->admin)->post(route('goods-receipts.store'), [
            'purchase_order_id' => $po->id,
            'delivery_note_no'  => 'DC-9921',
            'received_date'     => now()->toDateString(),
            'received'          => [$poItem->id => 10],
            'serials'           => [$poItem->id => $serialsText],
        ]);

        $response->assertRedirect();

        // Stock quantity should now be 10
        $this->assertEquals(10, $product->fresh()->stock_quantity);

        // 10 serials registered
        $this->assertEquals(10, GoodsReceiptSerial::where('product_id', $product->id)->count());
    }

    /**
     * Test Stage 3: Material Requisition & Dispatch to Site (Stock Out)
     */
    public function test_stage_3_material_dispatch_deducts_warehouse_stock(): void
    {
        $product = Product::create([
            'name'           => 'Hikvision 4MP ColorVu Dome Camera',
            'sku'            => 'DS-2CD2143G2-I',
            'unit_price'     => 4500,
            'cost_price'     => 3200,
            'stock_quantity' => 10,
            'track_serial'   => true,
            'is_active'      => true,
        ]);

        $lead = Lead::create(['customer_name' => 'Green Valley Tech Park', 'phone' => '9840123456']);
        $company = Company::firstOrCreate(['name' => 'Precision IT Systems'], ['code' => 'PRECISION', 'is_active' => true]);

        $project = Project::create([
            'project_code' => 'PRJ-TEST-001',
            'title'        => 'Green Valley CCTV Deployment',
            'lead_id'      => $lead->id,
            'company_id'   => $company->id,
            'status'       => 'in_progress',
        ]);

        // Requisition 2 cameras
        $this->actingAs($this->admin)->post(route('projects.materials.store', $project), [
            'item_name'  => $product->name,
            'product_id' => $product->id,
            'quantity'   => 2,
            'unit'       => 'Nos',
            'unit_cost'  => 3200,
            'source'     => 'warehouse',
        ]);

        $this->assertDatabaseHas('project_materials', [
            'project_id' => $project->id,
            'product_id' => $product->id,
            'quantity'   => 2,
        ]);

        // Issue 2 cameras to technician
        $response = $this->actingAs($this->admin)->post(route('projects.material-issues.store', $project), [
            'product_id' => $product->id,
            'quantity'   => 2,
            'unit'       => 'Nos',
            'type'       => 'issue',
            'issued_on'  => now()->toDateString(),
            'user_id'    => $this->technician->id,
            'notes'      => 'Dispatched to technician for site setup',
        ]);

        $response->assertRedirect();

        // Warehouse stock deducted from 10 to 8
        $this->assertEquals(8, $product->fresh()->stock_quantity);
    }

    /**
     * Test Stage 4: Technician On-Site Installation and Asset Registration
     */
    public function test_stage_4_technician_can_register_installed_hardware_with_warranty_activation(): void
    {
        $product = Product::create([
            'name'                    => 'Hikvision 4MP ColorVu Dome Camera',
            'sku'                     => 'DS-2CD2143G2-I',
            'unit_price'              => 4500,
            'cost_price'              => 3200,
            'stock_quantity'          => 8,
            'default_warranty_months' => 36,
            'is_active'               => true,
        ]);

        $lead = Lead::create(['customer_name' => 'Green Valley Tech Park', 'phone' => '9840123456']);

        $response = $this->actingAs($this->technician)->post(route('equipment.store'), [
            'lead_id'           => $lead->id,
            'product_id'        => $product->id,
            'equipment_name'    => 'Hikvision 4MP ColorVu Dome Camera',
            'serial_number'     => 'HK-DS2143-001',
            'mac_address'       => 'BC:A8:A6:11:22:01',
            'location_tag'      => 'Main Entrance Gate',
            'installation_date' => now()->toDateString(),
            'status'            => 'active',
        ]);

        $response->assertRedirect(route('equipment.index'));

        $equipment = InstalledEquipment::where('serial_number', 'HK-DS2143-001')->first();
        $this->assertNotNull($equipment);
        $this->assertEquals('Main Entrance Gate', $equipment->location_tag);
        $this->assertEquals(now()->toDateString(), $equipment->installation_date->toDateString());
        // 36 months warranty calculation
        $this->assertEquals(now()->addMonths(36)->toDateString(), $equipment->manufacturer_warranty_expiry->toDateString());
        // 12 months service warranty calculation
        $this->assertEquals(now()->addMonths(12)->toDateString(), $equipment->service_warranty_expiry->toDateString());
        // Live warranty status should be active
        $this->assertEquals('active', $equipment->mfg_warranty_status);
    }

    /**
     * Test Stage 5: Live Warranty Tracking Badges and RMA Defect Lifecycle
     */
    public function test_stage_5_warranty_badges_and_rma_claim_initiation(): void
    {
        $product = Product::create([
            'name'           => 'Hikvision 4MP ColorVu Dome Camera',
            'sku'            => 'DS-2CD2143G2-I',
            'unit_price'     => 4500,
            'cost_price'     => 3200,
            'is_active'      => true,
        ]);

        $supplier = Supplier::create(['name' => 'Hikvision India Depot', 'phone' => '7010384088', 'is_active' => true]);
        $lead = Lead::create(['customer_name' => 'Green Valley Tech Park', 'phone' => '9840123456']);

        // 1. Active warranty
        $activeEq = InstalledEquipment::create([
            'lead_id'                      => $lead->id,
            'product_id'                   => $product->id,
            'equipment_name'               => 'Active Camera',
            'serial_number'                => 'HK-ACTIVE-001',
            'installation_date'            => now()->toDateString(),
            'manufacturer_warranty_expiry' => now()->addMonths(36)->toDateString(),
            'status'                       => 'active',
        ]);
        $this->assertEquals('active', $activeEq->mfg_warranty_status);

        // 2. Expiring soon warranty (< 30 days)
        $soonEq = InstalledEquipment::create([
            'lead_id'                      => $lead->id,
            'product_id'                   => $product->id,
            'equipment_name'               => 'Expiring Soon Camera',
            'serial_number'                => 'HK-SOON-002',
            'installation_date'            => now()->subMonths(35)->toDateString(),
            'manufacturer_warranty_expiry' => now()->addDays(15)->toDateString(),
            'status'                       => 'active',
        ]);
        $this->assertEquals('expiring_soon', $soonEq->mfg_warranty_status);

        // 3. Expired warranty
        $expiredEq = InstalledEquipment::create([
            'lead_id'                      => $lead->id,
            'product_id'                   => $product->id,
            'equipment_name'               => 'Expired Camera',
            'serial_number'                => 'HK-EXPIRED-003',
            'installation_date'            => now()->subMonths(40)->toDateString(),
            'manufacturer_warranty_expiry' => now()->subDays(10)->toDateString(),
            'status'                       => 'active',
        ]);
        $this->assertEquals('expired', $expiredEq->mfg_warranty_status);

        // 4. Initiate RMA Claim on equipment
        $response = $this->actingAs($this->admin)->post(route('rma.store'), [
            'supplier_id'              => $supplier->id,
            'product_id'               => $product->id,
            'installed_equipment_id'   => $activeEq->id,
            'lead_id'                  => $lead->id,
            'faulty_serial_number'     => $activeEq->serial_number,
            'fault_category'           => 'sensor_defect',
            'issue_description'        => 'Sensor defect / No video output',
            'warranty_status_at_claim' => 'under_warranty',
            'status'                   => 'draft',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('rma_claims', [
            'installed_equipment_id' => $activeEq->id,
            'faulty_serial_number'   => 'HK-ACTIVE-001',
            'fault_category'         => 'sensor_defect',
        ]);
    }
}
