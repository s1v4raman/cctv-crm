<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Services\HeaderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldQuotationAndProductPricingApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $employee;
    private User $technician;
    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Boss']);
        $this->employee = User::factory()->create(['role' => 'staff', 'name' => 'Staff Suresh']);
        $this->technician = User::factory()->create(['role' => 'technician', 'name' => 'Tech Ramesh']);

        $this->lead = Lead::create([
            'customer_name' => 'Kovai Tech Park',
            'phone' => '9876543210',
            'email' => 'contact@kovaitech.com',
            'site_address' => 'Avinashi Road, Coimbatore',
            'status' => 'contacted',
        ]);
    }

    public function test_technician_and_employee_quotations_are_not_locked_and_alert_admin(): void
    {
        $payload = [
            'quotation_date' => now()->format('Y-m-d'),
            'valid_until' => now()->addDays(15)->format('Y-m-d'),
            'tax_percent' => 18,
            'discount' => 0,
            'pdf_format' => '1',
            'pricing_mode' => 'itemized',
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => '4MP IP Bullet Camera',
                    'quantity' => 4,
                    'unit' => 'Nos',
                    'unit_price' => 3200.00,
                ],
            ],
        ];

        // 1. Technician creates quotation
        $response = $this->actingAs($this->technician)->post(route('quotations.store', $this->lead), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('technician.dashboard'));

        $techQuote = Quotation::where('lead_id', $this->lead->id)->latest()->first();
        $this->assertNotNull($techQuote);
        $this->assertEquals('draft', $techQuote->status, 'Technician quotation must be saved as draft/unblocked, not pending_approval.');

        // Verify Admin alert notification was logged
        $this->assertDatabaseHas('notification_logs', [
            'reference_type' => Quotation::class,
            'reference_id' => $techQuote->id,
            'created_by' => $this->technician->id,
        ]);

        // Verify Technician can download PDF without approval error
        $pdfResponse = $this->actingAs($this->technician)->get(route('quotations.pdf', $techQuote));
        $pdfResponse->assertStatus(200);

        // Verify Admin sees format preview options on quotation show page
        $adminView = $this->actingAs($this->admin)->get(route('quotations.show', $techQuote));
        $adminView->assertStatus(200);
        $adminView->assertSee('Field Quotation Format Preview');
        $adminView->assertSee(route('quotations.preview', $techQuote));

        // 2. Employee creates quotation
        $payload['items'][0]['item_name'] = '8CH 4K NVR Recorder';
        $payload['items'][0]['unit_price'] = 8500.00;
        $payload['items'][0]['quantity'] = 1;

        $empResponse = $this->actingAs($this->employee)->post(route('quotations.store', $this->lead), $payload);
        $empResponse->assertSessionHasNoErrors();

        $empQuote = Quotation::where('lead_id', $this->lead->id)->latest('id')->first();
        $this->assertEquals('draft', $empQuote->status);

        // Verify Admin topbar notifications include the field quotation alert
        $adminNotifs = HeaderNotificationService::getNotificationsForUser($this->admin);
        $this->assertTrue(collect($adminNotifs['items'])->contains(function ($item) use ($techQuote) {
            return str_contains($item['title'] ?? '', $techQuote->quotation_no) || str_contains($item['description'] ?? '', 'Technician');
        }));
    }

    public function test_employee_cannot_add_cost_or_sale_price_and_product_is_placed_in_waiting_list(): void
    {
        $payload = [
            'name' => 'CP Plus 2MP Wi-Fi PT Camera',
            'category' => 'camera',
            'unit' => 'Nos',
            'cost_price' => 1900.00, // Employee attempts to submit cost
            'unit_price' => 2800.00, // Employee attempts to submit sale price
            'stock_quantity' => 5,
        ];

        $response = $this->actingAs($this->employee)->post(route('products.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index', ['status' => 'pending']));

        $product = Product::where('name', 'CP Plus 2MP Wi-Fi PT Camera')->first();
        $this->assertNotNull($product);

        // Backend must enforce cost_price = 0, unit_price = 0 and status = 'pending' for employee creations
        $this->assertEquals(0.00, (float) $product->cost_price);
        $this->assertEquals(0.00, (float) $product->unit_price);
        $this->assertEquals('pending', $product->status);

        // Admin alert log exists
        $this->assertDatabaseHas('notification_logs', [
            'reference_type' => Product::class,
            'reference_id' => $product->id,
            'event_type' => 'product_pending_cost_approval',
        ]);

        // Non-admin employee cannot approve product
        $unauthApprove = $this->actingAs($this->employee)->post(route('products.approve', $product), [
            'category' => 'camera',
            'cost_price' => 2000.00,
            'unit_price' => 3000.00,
            'unit' => 'Nos',
        ]);
        $unauthApprove->assertStatus(403);

        // Admin approves product and assigns verified cost & sale price
        $adminApprove = $this->actingAs($this->admin)->post(route('products.approve', $product), [
            'category' => 'camera',
            'cost_price' => 2100.00,
            'unit_price' => 3200.00,
            'unit' => 'Nos',
        ]);
        $adminApprove->assertRedirect();
        $adminApprove->assertSessionHas('status');

        $product->refresh();
        $this->assertEquals('approved', $product->status);
        $this->assertEquals(2100.00, (float) $product->cost_price);
        $this->assertEquals(3200.00, (float) $product->unit_price);
    }

    public function test_employee_and_technician_quick_add_product_hides_cost_and_sets_pending(): void
    {
        $payload = [
            'name' => 'Hikvision Cat6 UTP 305M Drum',
            'category' => 'cable',
            'unit' => 'Roll',
            'cost_price' => 5500.00, // Employee attempts to submit cost
            'unit_price' => 7500.00, // Employee attempts to submit price
            'stock_quantity' => 10,
        ];

        // 1. Employee quick adds
        $empRes = $this->actingAs($this->employee)->postJson(route('products.quick-store'), $payload);
        $empRes->assertOk();
        $empRes->assertJsonPath('success', true);
        
        $prod1 = Product::where('name', 'Hikvision Cat6 UTP 305M Drum')->first();
        $this->assertNotNull($prod1);
        $this->assertEquals(0.00, (float) $prod1->cost_price);
        $this->assertEquals(0.00, (float) $prod1->unit_price);
        $this->assertEquals('pending', $prod1->status);

        // 2. Technician quick adds
        $techPayload = [
            'name' => 'Dahua 8CH PoE Switch 100Mbps',
            'category' => 'networking',
            'unit' => 'Nos',
            'cost_price' => 3200.00,
            'unit_price' => 4500.00,
            'stock_quantity' => 2,
        ];
        $techRes = $this->actingAs($this->technician)->postJson(route('products.quick-store'), $techPayload);
        $techRes->assertOk();
        $techRes->assertJsonPath('success', true);

        $prod2 = Product::where('name', 'Dahua 8CH PoE Switch 100Mbps')->first();
        $this->assertNotNull($prod2);
        $this->assertEquals(0.00, (float) $prod2->cost_price);
        $this->assertEquals(0.00, (float) $prod2->unit_price);
        $this->assertEquals('pending', $prod2->status);

        // Verify Admin alert notification logged
        $this->assertDatabaseHas('notification_logs', [
            'reference_type' => Product::class,
            'reference_id' => $prod2->id,
            'event_type' => 'product_pending_cost_approval',
        ]);
    }
}
