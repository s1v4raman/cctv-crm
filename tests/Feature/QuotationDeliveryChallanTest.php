<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationDeliveryChallanTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleQuotation(User $creator): Quotation
    {
        $lead = Lead::create([
            'customer_name' => 'Faculty of Pharmacy',
            'phone' => '9876543210',
            'address' => 'ACS Medical College & Hospital Campus, Velappanchavadi, Chennai - 77',
            'site_address' => 'ACS Medical College & Hospital Campus, Velappanchavadi, Chennai - 77',
            'gst_number' => '33AADTM8372L1Z5',
            'status' => 'new',
            'created_by' => $creator->id,
        ]);

        $quotation = Quotation::create([
            'lead_id' => $lead->id,
            'created_by' => $creator->id,
            'quotation_no' => 'PITS/QUOT/26-27/20',
            'quotation_date' => '2026-06-17',
            'subtotal' => 10000,
            'tax_percent' => 18,
            'tax_amount' => 1800,
            'total' => 11800,
            'status' => 'approved',
            'pdf_format' => '1',
            'pricing_mode' => 'itemized',
            'doc_type' => 'quotation',
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'item_name' => 'Cat6 Cable in Meters',
            'hsn_code' => '854449',
            'quantity' => 355,
            'unit' => 'MTR',
            'unit_price' => 25,
            'total_price' => 8875,
        ]);

        return $quotation;
    }

    public function test_admin_staff_and_technician_see_three_line_toolbar_and_challan_controls(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $tech = User::factory()->create(['role' => 'technician']);
        $quotation = $this->createSampleQuotation($admin);

        foreach ([$admin, $staff, $tech] as $user) {
            $res = $this->actingAs($user)->get(route('quotations.show', $quotation));
            $res->assertOk()
                ->assertSee('Format 1 (Precision)')
                ->assertSee('Format 2 (NP Solutions)')
                ->assertSee('Format 3 (Linepix)')
                ->assertDontSee('Format 4')
                ->assertSee('With Product Cost &amp; Total', false)
                ->assertSee('Total Cost Only')
                ->assertSee('Delivery Challan')
                ->assertSee('Tax Invoice')
                ->assertSee('Download PDF');
        }
    }

    public function test_delivery_challan_format1_and_format2_pdf_and_set_format_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $quotation = $this->createSampleQuotation($admin);

        // Save Delivery Challan format 2 via set-format
        $setRes = $this->actingAs($admin)->post(route('quotations.set-format', $quotation), [
            'pdf_format' => '2',
            'pricing_mode' => 'total_only',
            'doc_type' => 'challan',
        ]);
        $setRes->assertRedirect();
        $this->assertDatabaseHas('quotations', [
            'id' => $quotation->id,
            'pdf_format' => '2',
            'pricing_mode' => 'total_only',
            'doc_type' => 'challan',
        ]);

        // Render Format 1 Delivery Challan PDF
        $pdf1 = $this->actingAs($admin)->get(route('quotations.download-pdf', [$quotation, '1', 'doc_type' => 'challan']));
        $pdf1->assertOk();
        $this->assertStringContainsString('Delivery_Challan_', $pdf1->headers->get('Content-Disposition'));

        // Render Format 2 Delivery Challan PDF
        $pdf2 = $this->actingAs($admin)->get(route('quotations.download-pdf', [$quotation, '2', 'doc_type' => 'challan']));
        $pdf2->assertOk();
        $this->assertStringContainsString('Delivery_Challan_NP_26-27_DC-020', $pdf2->headers->get('Content-Disposition'));

        // Render Format 3 (Linepix) Delivery Challan view & PDF
        $html3 = view('quotations.pdf.challan_format3', ['quotation' => $quotation->load(['lead', 'items'])])->render();
        $this->assertStringContainsString('LINEPIX', $html3);
        $this->assertStringContainsString('#3875c5', $html3);
        $this->assertStringContainsString('Delivery Challan', $html3);
        $this->assertStringNotContainsString('Precision IT Systems', $html3);

        $pdf3 = $this->actingAs($admin)->get(route('quotations.download-pdf', [$quotation, '3', 'doc_type' => 'challan']));
        $pdf3->assertOk();
        $this->assertStringContainsString('Delivery_Challan_', $pdf3->headers->get('Content-Disposition'));
    }
}
