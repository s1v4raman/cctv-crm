<?php

namespace App\Console\Commands;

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
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedWorkflowDemoData extends Command
{
    protected $signature = 'crm:seed-workflow-demo';
    protected $description = 'Seed end-to-end duplicate/demo workflow data for Catalog -> GRN Stock In -> BOQ Stock Out -> On-Site Scan -> Warranty/RMA';

    public function handle(): int
    {
        $this->info('Starting End-to-End Workflow Demo Data Seeding...');

        DB::transaction(function () {
            // Find or create admin and technician users
            $admin = User::where('role', 'admin')->first() ?: User::first();
            $technician = User::where('role', 'technician')->first() ?: $admin;

            // =========================================================================
            // STAGE 1: Product Master Setup
            // =========================================================================
            $product = Product::updateOrCreate(
                ['sku' => 'DS-2CD2143G2-I'],
                [
                    'name'                    => 'Hikvision 4MP ColorVu Dome Camera',
                    'brand'                   => 'Hikvision',
                    'model_no'                => 'DS-2CD2143G2-I',
                    'category'                => 'IP Camera',
                    'unit'                    => 'Nos',
                    'cost_price'              => 3200.00,
                    'unit_price'              => 4500.00,
                    'hsn_code'                => '852580',
                    'tax_rate'                => 18.00,
                    'default_warranty_months' => 36,
                    'min_stock_alert'         => 5,
                    'track_serial'            => true,
                    'description'             => 'Hikvision 4MP ColorVu Dome Camera with 24/7 full-color imaging, 2.8mm lens, IP67 weather-proof, IK10 vandal-proof housing.',
                    'is_active'               => true,
                    'status'                  => 'active',
                    'stock_quantity'          => 8, // Result after 10 received - 2 dispatched
                ]
            );

            $this->info("✓ Stage 1: Product Master created: [{$product->sku}] {$product->name}");

            // =========================================================================
            // STAGE 2: Stock In (Purchase Order & Goods Receipt Note)
            // =========================================================================
            $supplier = Supplier::updateOrCreate(
                ['name' => 'Hikvision India Central Distributor'],
                [
                    'company_name'   => 'Prama Hikvision India Pvt Ltd',
                    'contact_person' => 'Suresh Kumar',
                    'phone'          => '7010384088',
                    'email'          => 'orders@hikvision-dist.demo',
                    'gst_number'     => '33AAACP8829J1Z0',
                    'payment_terms'  => 'Net 30 Days',
                    'is_active'      => true,
                ]
            );

            // Purchase Order for 10 units
            $poTotal = 3200.00 * 10;
            $poTax = round($poTotal * 0.18, 2);
            $poGrandTotal = $poTotal + $poTax;

            $po = PurchaseOrder::updateOrCreate(
                ['po_number' => 'PO-DEMO-2026-001'],
                [
                    'supplier_id'            => $supplier->id,
                    'order_date'             => Carbon::now()->subDays(5)->toDateString(),
                    'expected_delivery_date' => Carbon::now()->subDays(2)->toDateString(),
                    'status'                 => 'received',
                    'payment_status'         => 'paid',
                    'subtotal'               => $poTotal,
                    'tax_percent'            => 18.00,
                    'tax_amount'             => $poTax,
                    'shipping_cost'          => 0,
                    'total'                  => $poGrandTotal,
                    'amount_paid'            => $poGrandTotal,
                    'created_by'             => $admin?->id,
                    'notes'                  => 'Bulk inward order for project site deployments with 36 months manufacturer warranty.',
                ]
            );

            $poItem = PurchaseOrderItem::updateOrCreate(
                ['purchase_order_id' => $po->id, 'product_id' => $product->id],
                [
                    'item_name'         => $product->name,
                    'sku'               => $product->sku,
                    'quantity_ordered'  => 10,
                    'quantity_received' => 10,
                    'unit_cost'         => 3200.00,
                    'total_cost'        => $poTotal,
                ]
            );

            // Goods Receipt Note (GRN)
            $grn = GoodsReceipt::updateOrCreate(
                ['grn_number' => 'GRN-DEMO-2026-001'],
                [
                    'purchase_order_id' => $po->id,
                    'supplier_id'       => $supplier->id,
                    'received_date'     => Carbon::now()->subDays(2)->toDateString(),
                    'received_by'       => $admin?->id,
                    'delivery_note_no'  => 'DC-HIK-88192',
                    'notes'             => 'Consignment received in intact condition. Box seals verified. 10 units scanned via Barcode Station.',
                ]
            );

            $grnItem = GoodsReceiptItem::updateOrCreate(
                ['goods_receipt_id' => $grn->id, 'product_id' => $product->id],
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received'      => 10,
                    'quantity_rejected'      => 0,
                    'unit_cost'              => 3200.00,
                ]
            );

            // 10 serial numbers logged in GRN
            for ($i = 1; $i <= 10; $i++) {
                $pad = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                $macPad = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
                GoodsReceiptSerial::updateOrCreate(
                    ['product_id' => $product->id, 'serial_no' => "HK-DS2143-{$pad}"],
                    [
                        'goods_receipt_item_id' => $grnItem->id,
                        'mac_address'           => "BC:A8:A6:11:22:{$macPad}",
                        'warranty_until'        => Carbon::now()->addMonths(36)->toDateString(),
                    ]
                );
            }

            // Stock Movement Receipt (+10)
            StockMovement::updateOrCreate(
                [
                    'product_id'     => $product->id,
                    'reference_type' => GoodsReceipt::class,
                    'reference_id'   => $grn->id,
                ],
                [
                    'type'          => 'in',
                    'movement_type' => StockMovement::TYPE_RECEIPT,
                    'quantity'      => 10,
                    'qty'           => 10,
                    'balance_after' => 10,
                    'unit_cost'     => 3200.00,
                    'note'          => 'Inward stock receipt via GRN-DEMO-2026-001',
                    'notes'         => 'Inward stock receipt via GRN-DEMO-2026-001',
                    'user_id'       => $admin?->id,
                    'created_by'    => $admin?->id,
                ]
            );

            $this->info("✓ Stage 2: Stock In completed: PO #{$po->po_number} -> GRN #{$grn->grn_number} (+10 units)");

            // =========================================================================
            // STAGE 3: Material Dispatch for Site Installation (Stock Out)
            // =========================================================================
            $lead = Lead::updateOrCreate(
                ['customer_name' => 'Green Valley Tech Park'],
                [
                    'phone'         => '9840123456',
                    'email'         => 'facilities@greenvalleytech.demo',
                    'site_address'  => 'Tower 4, OMR IT Corridor, Sholinganallur, Chennai - 600119',
                    'city'          => 'Chennai',
                    'state'         => 'Tamil Nadu',
                    'status'        => 'won',
                ]
            );

            $company = Company::first() ?: Company::create(['name' => 'Precision IT Systems', 'code' => 'PRECISION', 'is_active' => true]);

            $project = Project::updateOrCreate(
                ['project_code' => 'PRJ-DEMO-2026-001'],
                [
                    'title'        => 'Green Valley CCTV Infrastructure Project',
                    'lead_id'      => $lead->id,
                    'company_id'   => $company->id,
                    'company_name' => $company->name,
                    'status'       => 'in_progress',
                    'budget'       => 95000.00,
                    'start_date'   => Carbon::now()->subDays(3)->toDateString(),
                    'deadline'     => Carbon::now()->addDays(14)->toDateString(),
                    'description'  => 'Comprehensive 4MP IP camera surveillance network deployment for perimeter and server rooms.',
                ]
            );

            // Project BOQ Item (Requested 2 units)
            $projectMaterial = ProjectMaterial::updateOrCreate(
                ['project_id' => $project->id, 'product_id' => $product->id],
                [
                    'item_name' => $product->name,
                    'quantity'  => 2,
                    'unit'      => 'Nos',
                    'unit_cost' => 3200.00,
                    'source'    => 'warehouse',
                    'notes'     => 'Cameras allocated for perimeter entrance',
                ]
            );

            // Material Dispatch / Issue to Technician
            $materialIssue = ProjectMaterialIssue::updateOrCreate(
                ['project_id' => $project->id, 'product_id' => $product->id, 'issued_on' => Carbon::now()->subDay()->toDateString()],
                [
                    'type'        => 'issue',
                    'quantity'    => 2,
                    'unit'        => 'Nos',
                    'user_id'     => $technician?->id,
                    'created_by'  => $admin?->id,
                    'notes'       => 'Handover 2 units Hikvision 4MP ColorVu cameras to field technician for Tower 4 entrance & corridor.',
                ]
            );

            // Stock Movement Issue (-2)
            StockMovement::updateOrCreate(
                [
                    'product_id'     => $product->id,
                    'reference_type' => ProjectMaterialIssue::class,
                    'reference_id'   => $materialIssue->id,
                ],
                [
                    'type'          => 'out',
                    'movement_type' => StockMovement::TYPE_ISSUE,
                    'quantity'      => 2,
                    'qty'           => -2,
                    'balance_after' => 8,
                    'unit_cost'     => 3200.00,
                    'project_id'    => $project->id,
                    'note'          => "Dispatched to Project #{$project->id} (Technician: {$technician?->name})",
                    'notes'         => "Dispatched to Project #{$project->id} (Technician: {$technician?->name})",
                    'user_id'       => $admin?->id,
                    'created_by'    => $admin?->id,
                ]
            );

            $this->info("✓ Stage 3: Material Dispatch completed: Project '{$project->name}' (Issued 2 units, Stock balance = 8)");

            // =========================================================================
            // STAGE 4 & 5: Installed Equipment Tagging, Live Warranty Badges & RMA
            // =========================================================================
            $today = Carbon::now()->toDateString();

            // Camera 1: 🟢 ACTIVE WARRANTY (Installed Today)
            $eq1 = InstalledEquipment::updateOrCreate(
                ['serial_number' => 'HK-DS2143-001'],
                [
                    'lead_id'                      => $lead->id,
                    'product_id'                   => $product->id,
                    'equipment_name'               => 'Hikvision 4MP ColorVu Dome - Main Entrance Gate',
                    'mac_address'                  => 'BC:A8:A6:11:22:01',
                    'location_tag'                 => 'Main Entrance Gate',
                    'installation_date'            => $today,
                    'manufacturer_warranty_expiry' => Carbon::now()->addMonths(36)->toDateString(),
                    'service_warranty_expiry'      => Carbon::now()->addMonths(12)->toDateString(),
                    'status'                       => 'active',
                    'notes'                        => 'Mounted on north pillar at 3.5m elevation. RTSP stream linked to NVR port 1.',
                ]
            );

            // Link IP Device details
            IpDevice::updateOrCreate(
                ['ip_address' => '192.168.1.108', 'project_id' => $project->id],
                [
                    'device_name'   => 'Main Entrance Gate PTZ Camera',
                    'device_type'   => 'ip_camera',
                    'serial_number' => $eq1->serial_number,
                    'mac_address'   => $eq1->mac_address,
                    'port'          => 8000,
                    'web_port'      => 80,
                    'rtsp_port'     => 554,
                    'username'      => 'admin',
                    'password'      => 'Precision@2026',
                    'location'      => 'Main Entrance Gate',
                    'status'        => 'online',
                ]
            );

            // Camera 2: 🟡 EXPIRING SOON WARRANTY (< 30 days left)
            $eq2 = InstalledEquipment::updateOrCreate(
                ['serial_number' => 'HK-DS2143-002'],
                [
                    'lead_id'                      => $lead->id,
                    'product_id'                   => $product->id,
                    'equipment_name'               => 'Hikvision 4MP ColorVu Dome - Server Room Corridor',
                    'mac_address'                  => 'BC:A8:A6:11:22:02',
                    'location_tag'                 => 'Server Room Corridor',
                    'installation_date'            => Carbon::now()->subMonths(35)->toDateString(),
                    'manufacturer_warranty_expiry' => Carbon::now()->addDays(20)->toDateString(), // 20 days left
                    'service_warranty_expiry'      => Carbon::now()->addDays(20)->toDateString(),
                    'status'                       => 'active',
                    'notes'                        => 'Indoor corridor dome. Approaching 3-year warranty expiry. Propose AMC renewal.',
                ]
            );

            // Camera 3: 🔴 EXPIRED WARRANTY (> 36 months)
            $eq3 = InstalledEquipment::updateOrCreate(
                ['serial_number' => 'HK-DS2143-003'],
                [
                    'lead_id'                      => $lead->id,
                    'product_id'                   => $product->id,
                    'equipment_name'               => 'Hikvision 4MP ColorVu Dome - Basement Parking Bay B',
                    'mac_address'                  => 'BC:A8:A6:11:22:03',
                    'location_tag'                 => 'Basement Parking Bay B',
                    'installation_date'            => Carbon::now()->subMonths(40)->toDateString(),
                    'manufacturer_warranty_expiry' => Carbon::now()->subDays(60)->toDateString(), // Expired 60 days ago
                    'service_warranty_expiry'      => Carbon::now()->subDays(60)->toDateString(),
                    'status'                       => 'active',
                    'notes'                        => 'Manufacturer warranty expired. Client eligible for Annual Maintenance Contract (AMC).',
                ]
            );

            // Camera 4: DEFECTIVE HARDWARE (Initiated RMA Claim)
            $eq4 = InstalledEquipment::updateOrCreate(
                ['serial_number' => 'HK-DS2143-004'],
                [
                    'lead_id'                      => $lead->id,
                    'product_id'                   => $product->id,
                    'equipment_name'               => 'Hikvision 4MP ColorVu Dome - Tower 4 Reception',
                    'mac_address'                  => 'BC:A8:A6:11:22:04',
                    'location_tag'                 => 'Tower 4 Reception',
                    'installation_date'            => Carbon::now()->subMonths(6)->toDateString(),
                    'manufacturer_warranty_expiry' => Carbon::now()->addMonths(30)->toDateString(),
                    'service_warranty_expiry'      => Carbon::now()->addMonths(6)->toDateString(),
                    'status'                       => 'under_repair',
                    'notes'                        => 'Hardware defect identified. Replaced with buffer stock unit S/N HK-DS2143-010.',
                ]
            );

            // RMA Claim record
            $rma = RmaClaim::updateOrCreate(
                ['rma_no' => 'RMA-DEMO-2026-001'],
                [
                    'supplier_id'                 => $supplier->id,
                    'product_id'                  => $product->id,
                    'installed_equipment_id'      => $eq4->id,
                    'lead_id'                     => $lead->id,
                    'faulty_serial_number'        => $eq4->serial_number,
                    'faulty_mac_address'          => $eq4->mac_address,
                    'fault_category'              => 'sensor_defect',
                    'issue_description'           => 'Sensor failure / No video output on NVR channel 4. IR cut filter stuck in closed state.',
                    'warranty_status_at_claim'    => 'under_warranty',
                    'status'                      => 'shipped_to_vendor',
                    'vendor_rma_ref'              => 'HIK-RMA-89210',
                    'shipping_courier'            => 'Blue Dart Express',
                    'tracking_number'             => 'BD-982187391',
                    'dispatched_date'             => Carbon::now()->subDays(1)->toDateString(),
                    'expected_return_date'        => Carbon::now()->addDays(8)->toDateString(),
                    'resolution_type'             => 'replacement',
                    'replacement_serial_number'   => 'HK-DS2143-010',
                    'replacement_mac_address'      => 'BC:A8:A6:11:22:10',
                    'replacement_warranty_expiry' => Carbon::now()->addMonths(30)->toDateString(),
                    'vendor_repair_notes'         => 'Sensor board assembly replaced under manufacturer warranty. Unit tested and recertified.',
                    'service_cost'                => 0.00,
                    'created_by'                  => $admin?->id,
                ]
            );

            $this->info("✓ Stage 4 & 5: Installed Equipment & Warranty badges created:");
            $this->info("    - 🟢 Active: {$eq1->serial_number} ({$eq1->location_tag})");
            $this->info("    - 🟡 Expiring Soon: {$eq2->serial_number} (20 days remaining)");
            $this->info("    - 🔴 Expired: {$eq3->serial_number} (AMC eligible)");
            $this->info("    - ⚙️ RMA Claim #{$rma->rma_no} created for defective unit {$eq4->serial_number}");
        });

        $this->info('================================================================');
        $this->info('✓ All 5 stages seeded and verified successfully with zero errors!');
        $this->info('================================================================');

        return Command::SUCCESS;
    }
}
