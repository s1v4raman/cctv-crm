<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationTaxInvoiceFormatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Lead $lead;
    private Quotation $quotation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'theme_accent' => 'blue',
            'theme_style' => 'default',
        ]);

        $this->lead = Lead::create([
            'customer_name' => 'Apex Healthcare Hospital',
            'phone' => '9840123456',
            'site_address' => "100 GST Road\nGuindy, Chennai 600032",
            'status' => 'contacted',
        ]);

        $this->quotation = Quotation::create([
            'lead_id' => $this->lead->id,
            'quotation_no' => 'QT-20261123-0099',
            'quotation_date' => now(),
            'valid_until' => now()->addDays(15),
            'subtotal' => 50000,
            'tax_percent' => 18,
            'tax_amount' => 9000,
            'total' => 59000,
            'pdf_format' => '1',
            'pricing_mode' => 'itemized',
            'doc_type' => 'quotation',
            'status' => 'approved',
        ]);

        QuotationItem::create([
            'quotation_id' => $this->quotation->id,
            'item_name' => 'CP Plus 4MP Dome Camera',
            'description' => 'Night vision IP dome camera',
            'quantity' => 10,
            'unit_price' => 3500,
            'total' => 35000,
        ]);

        QuotationItem::create([
            'quotation_id' => $this->quotation->id,
            'item_name' => '16 Channel 4K NVR',
            'description' => 'Network video recorder with 2 SATA slots',
            'quantity' => 1,
            'unit_price' => 15000,
            'total' => 15000,
        ]);
    }

    public function test_show_page_renders_method_button_strip_for_layout_and_doc_type(): void
    {
        $response = $this->actingAs($this->admin)->get(route('quotations.show', $this->quotation));

        $response->assertStatus(200);
        $response->assertSeeText('Layout:');
        $response->assertSeeText('Format 1 (Precision)');
        $response->assertSeeText('Format 2 (NP Solutions)');
        $response->assertSeeText('Format 3 (Linepix)');
        $response->assertSeeText('Pricing Mode:');
        $response->assertSeeText('With Product Cost & Total');
        $response->assertSeeText('Total Cost Only');
        $response->assertSeeText('Tax Invoice');
        $response->assertSee('show-tab-fmt-1');
        $response->assertSee('show-tab-mode-tax_invoice');
    }

    public function test_preview_page_renders_clickable_method_buttons_and_tax_invoice(): void
    {
        $response = $this->actingAs($this->admin)->get(route('quotations.preview', [
            $this->quotation,
            '1',
            'pricing_mode' => 'itemized',
            'doc_type' => 'invoice',
        ]));

        $response->assertStatus(200);
        $response->assertSeeText('Format 1 (Precision)');
        $response->assertSeeText('Format 2 (NP Solutions)');
        $response->assertSeeText('Format 3 (Linepix)');
        $response->assertSeeText('With Product Cost & Total');
        $response->assertSeeText('Total Cost Only');
        $response->assertSeeText('Tax Invoice');
        $response->assertSee('tab-mode-tax_invoice');
        $response->assertSee('doc_type=invoice');
    }

    public function test_user_can_persist_format_pricing_mode_and_doc_type(): void
    {
        $response = $this->actingAs($this->admin)->post(route('quotations.set-format', $this->quotation), [
            'pdf_format' => '2',
            'pricing_mode' => 'total_only',
            'doc_type' => 'invoice',
        ]);

        $response->assertRedirect();
        $this->quotation->refresh();

        $this->assertEquals('2', $this->quotation->pdf_format);
        $this->assertEquals('total_only', $this->quotation->pricing_mode);
        $this->assertEquals('invoice', $this->quotation->doc_type);
        $this->assertTrue($this->quotation->isTaxInvoice());
    }

    public function test_tax_invoice_pdf_streams_correctly_for_all_three_company_formats(): void
    {
        // Format 1: Precision IT Systems Tax Invoice
        $resF1 = $this->actingAs($this->admin)->get(route('quotations.download-pdf', [
            $this->quotation,
            '1',
            'doc_type' => 'invoice',
        ]));
        $resF1->assertStatus(200);
        $this->assertEquals('application/pdf', $resF1->headers->get('Content-Type'));
        $this->assertStringContainsString('Tax_Invoice_', $resF1->headers->get('Content-Disposition') ?? '');

        // Format 2: NP Solutions Tax Invoice
        $resF2 = $this->actingAs($this->admin)->get(route('quotations.download-pdf', [
            $this->quotation,
            '2',
            'doc_type' => 'invoice',
        ]));
        $resF2->assertStatus(200);
        $this->assertEquals('application/pdf', $resF2->headers->get('Content-Type'));
        $this->assertStringContainsString('Tax_Invoice_NP_', $resF2->headers->get('Content-Disposition') ?? '');

        // Format 3: Linepix Tax Invoice
        $resF3 = $this->actingAs($this->admin)->get(route('quotations.download-pdf', [
            $this->quotation,
            '3',
            'doc_type' => 'invoice',
        ]));
        $resF3->assertStatus(200);
        $this->assertEquals('application/pdf', $resF3->headers->get('Content-Type'));
        $this->assertStringContainsString('Tax_Invoice_LP_', $resF3->headers->get('Content-Disposition') ?? '');
    }

    public function test_quotation_formatted_invoice_numbers(): void
    {
        $invF1 = $this->quotation->getFormattedInvoiceNo('1');
        $invF2 = $this->quotation->getFormattedInvoiceNo('2');
        $invF3 = $this->quotation->getFormattedInvoiceNo('3');

        $this->assertMatchesRegularExpression('/\d{4}-\d{2}\/\d{3}/', $invF1); // e.g. 2026-27/099
        $this->assertMatchesRegularExpression('/NP\/\d{2}-\d{2}\/\d{4}/', $invF2); // e.g. NP/26-27/0099
        $this->assertMatchesRegularExpression('/LP\/\d{2}-\d{2}\/\d{2}/', $invF3); // e.g. LP/26-27/99
    }

    public function test_format1_tax_invoice_fits_cleanly_on_single_page(): void
    {
        $this->quotation->load(['lead', 'items']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('quotations.pdf.format1', [
            'quotation' => $this->quotation,
            'docType' => 'invoice',
        ]);
        $domPdf = $pdf->getDomPDF();
        $domPdf->render();
        $canvas = $domPdf->getCanvas();
        $this->assertEquals(1, $canvas->get_page_count());
    }

    public function test_format2_tax_invoice_renders_terms_header_border_dark_fonts_and_seal_spaces_across_2_5_and_12_items(): void
    {
        foreach ([2, 5, 12] as $count) {
            $quote = Quotation::create([
                'lead_id' => $this->lead->id,
                'quotation_no' => "NP-TEST-{$count}",
                'quotation_date' => now(),
                'valid_until' => now()->addDays(15),
                'subtotal' => $count * 10000,
                'tax_percent' => 18,
                'tax_amount' => round($count * 10000 * 0.18, 2),
                'total' => round($count * 10000 * 1.18, 2),
                'pdf_format' => '2',
                'pricing_mode' => 'itemized',
                'doc_type' => 'invoice',
                'status' => 'approved',
            ]);

            for ($i = 1; $i <= $count; $i++) {
                QuotationItem::create([
                    'quotation_id' => $quote->id,
                    'item_name' => "Security Camera Model {$i}",
                    'hsn_code' => '8525',
                    'quantity' => 2,
                    'unit' => 'Nos',
                    'unit_price' => 5000,
                    'total' => 10000,
                ]);
            }

            $quote->load(['lead', 'items']);
            $html = view('quotations.pdf.format2', [
                'quotation' => $quote,
                'docType' => 'invoice',
            ])->render();

            // Company header divider border & pure dark fonts
            $this->assertStringContainsString('border-bottom: 1.5px solid #555555', $html);
            $this->assertStringContainsString('color: #000000', $html);

            // All 5 Terms & Conditions lines, aligned Pay To & Seal spacing
            $this->assertStringContainsString('1. Goods once sold will not be taken back / return.', $html);
            $this->assertStringContainsString('2. Payment to be made by A/C Payee\'s Cheque/DD in favour of "NP Solutions".', $html);
            $this->assertStringContainsString('3. Repair/replacement is subjected to manufacturer policy.', $html);
            $this->assertStringContainsString('4. Warranty void if product is mishandled / burnt / physically damaged.', $html);
            $this->assertStringContainsString('5. This is computer generated invoice subjected to Chennai jurisdiction.', $html);
            $this->assertStringContainsString('class="pay-sign-table"', $html);
            $this->assertStringContainsString('For :NP SOLUTIONS', $html);
            $this->assertStringContainsString('Authorized Signatory', $html);

            // Even 12 products remain itemized on Format 2 Tax Invoice and fit on 1 page
            $this->assertStringContainsString("Security Camera Model {$count}", $html);
            $this->assertStringNotContainsString('Complete Turnkey CCTV Surveillance System', $html);

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            $domPdf = $pdf->getDomPDF();
            $domPdf->render();
            $this->assertEquals(1, $domPdf->getCanvas()->get_page_count(), "Expected 1 page for {$count} items");
        }
    }

    public function test_format1_tax_invoice_and_quotation_render_approved_layout_hsn_gstin_and_no_seal(): void
    {
        $gstLead = Lead::create([
            'customer_name' => 'Sobha Gardenia',
            'gstin'         => '34SSDCFG767',
            'phone'         => '9876543210',
            'site_address'  => 'Vengavasal, Tambaram, Tamil Nadu 600073',
            'state'         => 'Tamil Nadu',
            'state_code'    => '33',
            'status'        => 'quoted',
        ]);

        $quote = Quotation::create([
            'lead_id'        => $gstLead->id,
            'created_by'     => $this->admin->id,
            'quotation_no'   => 'QT-F1-GST-001',
            'quotation_date' => now(),
            'valid_until'    => now()->addDays(15),
            'subtotal'       => 10920.00,
            'tax_percent'    => 18,
            'tax_amount'     => 1965.60,
            'total'          => 12885.60,
            'pdf_format'     => '1',
            'pricing_mode'   => 'itemized',
            'doc_type'       => 'invoice',
            'status'         => 'approved',
        ]);

        $sampleItems = [
            ['name' => 'Fibre media converter, Gigabit, single-mode, SC (10/100/1000)', 'hsn' => '8517', 'qty' => 3, 'price' => 1600.00],
            ['name' => 'Outdoor enclosure box, IP65 polycarbonate, wall / pole mount', 'hsn' => '8538', 'qty' => 1, 'price' => 2800.00],
            ['name' => 'Splice protection sleeves & splice tray', 'hsn' => '8536', 'qty' => 8, 'price' => 40.00],
            ['name' => 'Fibre splicing by fusion splicer, including OTDR / power-meter testing', 'hsn' => '9987', 'qty' => 8, 'price' => 250.00],
            ['name' => 'Installation of enclosure box & media converters, configuration and link testing', 'hsn' => '9987', 'qty' => 1, 'price' => 1000.00],
        ];
        foreach ($sampleItems as $si) {
            QuotationItem::create([
                'quotation_id' => $quote->id,
                'item_name'    => $si['name'],
                'hsn_code'     => $si['hsn'],
                'quantity'     => $si['qty'],
                'unit'         => 'Nos',
                'unit_price'   => $si['price'],
                'total'        => round($si['qty'] * $si['price'], 2),
            ]);
        }

        $quote->load(['lead', 'items.product']);

        // 1. Format 1 Tax Invoice with customer GSTIN, HSN codes, no seal, 1 page
        $invoiceHtml = view('quotations.pdf.format1', [
            'quotation' => $quote,
            'docType'   => 'invoice',
        ])->render();

        $this->assertStringContainsString('Precision IT Systems', $invoiceHtml);
        $this->assertStringContainsString('GSTIN : 34SSDCFG767', $invoiceHtml);
        $this->assertStringContainsString('8517', $invoiceHtml);
        $this->assertStringContainsString('8538', $invoiceHtml);
        $this->assertStringContainsString('8536', $invoiceHtml);
        $this->assertStringContainsString('9987', $invoiceHtml);
        $this->assertStringContainsString('HDFC BANK, AVADI, TIRUVALLUR', $invoiceHtml);
        $this->assertStringContainsString('50200037858853', $invoiceHtml);
        $this->assertStringContainsString('HDFC0001038', $invoiceHtml);
        $this->assertStringContainsString('For : Precision IT Systems', $invoiceHtml);
        $this->assertStringContainsString('Authorized Signatory', $invoiceHtml);
        $this->assertStringNotContainsString('seal', strtolower(preg_replace('/f1-inv-.*?;/', '', $invoiceHtml)));

        $domPdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($invoiceHtml)->getDomPDF();
        $domPdf->render();
        $this->assertEquals(1, $domPdf->getCanvas()->get_page_count());

        // 2. Format 1 Quotation automatically displays stored customer GSTIN
        $quotationHtml = view('quotations.pdf.format1', [
            'quotation' => $quote,
            'docType'   => 'quotation',
        ])->render();
        $this->assertStringContainsString('GSTIN : 34SSDCFG767', $quotationHtml);

        // 3. Customer without GSTIN shows blank GSTIN : line on Tax Invoice
        $nonGstLead = Lead::create([
            'customer_name' => 'Sobha Gardenia No GST',
            'gstin'         => null,
            'phone'         => '9876543211',
            'site_address'  => 'Vengavasal, Tambaram, Tamil Nadu 600073',
        ]);
        $quote->setRelation('lead', $nonGstLead);
        $nonGstInvoiceHtml = view('quotations.pdf.format1', [
            'quotation' => $quote,
            'docType'   => 'invoice',
        ])->render();
        $this->assertStringContainsString('<div>GSTIN :</div>', $nonGstInvoiceHtml);
        $this->assertStringNotContainsString('34SSDCFG767', $nonGstInvoiceHtml);

        // 4. Format 2 (NP Solutions) & Format 3 (Linepix) Tax Invoices render stored GSTIN and blank GSTIN : line
        foreach (['2', '3'] as $fmt) {
            $quote->setRelation('lead', $gstLead);
            $fmtGstHtml = view("quotations.pdf.format{$fmt}", [
                'quotation' => $quote,
                'docType'   => 'invoice',
            ])->render();
            $this->assertStringContainsString('GSTIN : 34SSDCFG767', $fmtGstHtml);

            if ($fmt === '3') {
                $this->assertStringContainsString('margin-top: 16px;', $fmtGstHtml);
                $this->assertStringContainsString('height: 52px;', $fmtGstHtml);
                $this->assertStringContainsString('For :LINEPIX', $fmtGstHtml);
                $this->assertStringContainsString('Authorized Signatory', $fmtGstHtml);

                $f3Dom = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($fmtGstHtml)->getDomPDF();
                $f3Dom->render();
                $this->assertEquals(1, $f3Dom->getCanvas()->get_page_count());
            }

            $quote->setRelation('lead', $nonGstLead);
            $fmtBlankHtml = view("quotations.pdf.format{$fmt}", [
                'quotation' => $quote,
                'docType'   => 'invoice',
            ])->render();
            $this->assertStringContainsString('<div>GSTIN :</div>', $fmtBlankHtml);
            $this->assertStringNotContainsString('34SSDCFG767', $fmtBlankHtml);
        }
    }
}
