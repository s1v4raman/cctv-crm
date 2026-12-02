<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectShowLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_show_html_structure(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Sivaraman']);
        $project = Project::create([
            'project_code' => 'PRJ-2026-TEST',
            'title' => 'A.C.S. Medical College',
            'project_type' => 'hardware_cctv',
            'status' => 'in_progress',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('projects.show', $project));
        $response->assertStatus(200);

        $html = $response->getContent();
        $posHeader = strpos($html, 'crm-topbar');
        $posBack = strpos($html, 'back-link');
        
        $this->assertNotFalse($posHeader, 'crm-topbar must exist');
        $this->assertNotFalse($posBack, 'back-link must exist');
        $this->assertLessThan($posBack, $posHeader, 'crm-topbar must appear BEFORE back-link in HTML');
    }

    public function test_document_download_explains_when_file_missing(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Sivaraman']);
        $project = Project::create([
            'project_code' => 'PRJ-2026-TEST2',
            'title' => 'A.C.S. Medical College',
            'project_type' => 'hardware_cctv',
            'status' => 'in_progress',
            'created_by' => $admin->id,
        ]);

        $document = ProjectDocument::create([
            'project_id' => $project->id,
            'title' => 'Delivery Challan #73',
            'document_type' => 'delivery_challan',
            'dc_number' => '73',
            'file_name' => 'dc_73.pdf',
            'file_path' => 'projects/' . $project->id . '/documents/test_missing.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'storage_disk' => 'public',
            'uploaded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('projects.documents.download', $document));
        $response->assertNotFound();
        $response->assertSee('This file is no longer on the server');
        Storage::disk('public')->assertMissing($document->file_path);
    }

    public function test_assigned_materials_and_multi_item_give_to_site_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Sivaraman']);

        $prodA = \App\Models\Product::create([
            'sku' => 'CAM-4MP-01',
            'name' => '4MP IP Bullet Camera',
            'category' => 'camera',
            'unit' => 'Nos',
            'cost_price' => 2000,
            'unit_price' => 2800,
            'stock_quantity' => 20,
            'is_active' => true,
            'status' => 'approved',
        ]);

        $prodB = \App\Models\Product::create([
            'sku' => 'CAB-CAT6-01',
            'name' => 'Cat6 Outdoor Cable',
            'category' => 'cable',
            'unit' => 'Mtr',
            'cost_price' => 15,
            'unit_price' => 25,
            'stock_quantity' => 500,
            'is_active' => true,
            'status' => 'approved',
        ]);

        $project = Project::create([
            'project_code' => 'PRJ-MULTI-01',
            'title' => 'Multi Issue Site',
            'project_type' => 'hardware_cctv',
            'status' => 'in_progress',
            'created_by' => $admin->id,
        ]);

        \App\Models\ProjectMaterial::create([
            'project_id' => $project->id,
            'product_id' => $prodA->id,
            'item_name' => $prodA->name,
            'quantity' => 6,
            'unit' => 'Nos',
            'source' => 'warehouse',
            'status' => 'pending',
        ]);

        $showRes = $this->actingAs($admin)->get(route('projects.show', $project));
        $showRes->assertOk()
            ->assertSee('Project Assigned Materials')
            ->assertSee('All Products')
            ->assertSee('+ Add Item');

        // Give multiple items at once
        $postRes = $this->actingAs($admin)->post(route('projects.material-issues.store', $project), [
            'type' => 'issue',
            'issued_on' => now()->toDateString(),
            'items' => [
                ['product_id' => $prodA->id, 'quantity' => 4],
                ['product_id' => $prodB->id, 'quantity' => 100],
            ],
        ]);
        $postRes->assertRedirect();

        $this->assertEquals(16, (int) $prodA->fresh()->stock_quantity);
        $this->assertEquals(400, (int) $prodB->fresh()->stock_quantity);
        $this->assertDatabaseHas('project_material_issues', [
            'project_id' => $project->id,
            'product_id' => $prodA->id,
            'quantity' => 4,
            'type' => 'issue',
        ]);
        $this->assertDatabaseHas('project_material_issues', [
            'project_id' => $project->id,
            'product_id' => $prodB->id,
            'quantity' => 100,
            'type' => 'issue',
        ]);

        // Service/Installation item should NOT appear in project materials / Stock by product
        $serviceProd = \App\Models\Product::create([
            'sku' => 'PRD-OIENFH',
            'name' => 'Installation and Testing',
            'category' => 'service',
            'unit' => 'Job',
            'cost_price' => 5000,
            'unit_price' => 7000,
            'stock_quantity' => 0,
            'is_active' => true,
            'status' => 'approved',
        ]);

        \App\Models\ProjectMaterial::create([
            'project_id' => $project->id,
            'product_id' => $serviceProd->id,
            'item_name' => 'Installation and Testing',
            'quantity' => 1,
            'unit' => 'nos',
            'source' => 'warehouse',
            'status' => 'pending',
        ]);

        $filteredShow = $this->actingAs($admin)->get(route('projects.show', $project));
        $filteredShow->assertOk()
            ->assertSee('4MP IP Bullet Camera')
            ->assertSee('Given: 4 / 6')
            ->assertDontSee('PRD-OIENFH');

        // Multi-item Return to storeroom
        $returnRes = $this->actingAs($admin)->post(route('projects.material-issues.store', $project), [
            'type' => 'return',
            'issued_on' => now()->toDateString(),
            'items' => [
                ['product_id' => $prodA->id, 'quantity' => 2],
                ['product_id' => $prodB->id, 'quantity' => 50],
            ],
        ]);
        $returnRes->assertRedirect();

        $this->assertEquals(18, (int) $prodA->fresh()->stock_quantity);
        $this->assertEquals(450, (int) $prodB->fresh()->stock_quantity);
        $this->assertDatabaseHas('project_material_issues', [
            'project_id' => $project->id,
            'product_id' => $prodA->id,
            'quantity' => 2,
            'type' => 'return',
        ]);
        $this->assertDatabaseHas('project_material_issues', [
            'project_id' => $project->id,
            'product_id' => $prodB->id,
            'quantity' => 50,
            'type' => 'return',
        ]);

        // Issuing the last 1 unit (min level 1) to site sets storeroom stock to 0
        $lastOne = \App\Models\Product::create([
            'sku' => 'MIC-LAST-1',
            'name' => 'Ahuja Wireless Mic',
            'category' => 'accessory',
            'unit' => 'Nos',
            'cost_price' => 1000,
            'unit_price' => 1500,
            'stock_quantity' => 1,
            'min_stock_alert' => 1,
            'is_active' => true,
            'status' => 'approved',
        ]);

        $oneRes = $this->actingAs($admin)->post(route('projects.material-issues.store', $project), [
            'type' => 'issue',
            'issued_on' => now()->toDateString(),
            'product_id' => $lastOne->id,
            'quantity' => 1,
        ]);
        $oneRes->assertRedirect();
        $this->assertEquals(0, (int) $lastOne->fresh()->stock_quantity);

        // Emergency issue even when stock is 0 succeeds and keeps stock at 0
        $emgRes = $this->actingAs($admin)->post(route('projects.material-issues.store', $project), [
            'type' => 'issue',
            'emergency' => 1,
            'issued_on' => now()->toDateString(),
            'product_id' => $lastOne->id,
            'quantity' => 1,
        ]);
        $emgRes->assertRedirect();
        $this->assertEquals(0, (int) $lastOne->fresh()->stock_quantity);
    }
}
