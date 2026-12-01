<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupplierExternalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_user_can_search_google_places_suppliers_and_auto_import_without_duplicates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Config::set('services.google.places_api_key', 'test-google-key');

        Http::fake([
            'places.googleapis.com/*' => Http::response([
                'places' => [
                    [
                        'id' => 'ChIJTestHikvisionChennai',
                        'displayName' => ['text' => 'Hikvision Authorized Hub Chennai'],
                        'formattedAddress' => '42 Mount Road, Guindy, Chennai, Tamil Nadu 600032',
                        'nationalPhoneNumber' => '044 2250 1234',
                        'websiteUri' => 'https://hikvision-chennai.example.com',
                        'primaryTypeDisplayName' => ['text' => 'Security System Supplier'],
                        'addressComponents' => [
                            ['longText' => 'Chennai', 'types' => ['locality']],
                            ['longText' => 'Tamil Nadu', 'types' => ['administrative_area_level_1']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // 1. Search external suppliers
        $searchRes = $this->actingAs($admin)->getJson(route('suppliers.external-search', ['q' => 'Hikvision Chennai']));
        $searchRes->assertOk()
            ->assertJsonPath('source', 'google')
            ->assertJsonPath('results.0.external_id', 'ChIJTestHikvisionChennai')
            ->assertJsonPath('results.0.name', 'Hikvision Authorized Hub Chennai')
            ->assertJsonPath('results.0.city', 'Chennai')
            ->assertJsonPath('results.0.state', 'Tamil Nadu');

        // 2. Auto-import on click
        $payload = $searchRes->json('results.0');
        $importRes = $this->actingAs($admin)->postJson(route('suppliers.import-external'), $payload);
        $importRes->assertCreated()
            ->assertJsonPath('created', true)
            ->assertJsonPath('supplier.name', 'Hikvision Authorized Hub Chennai')
            ->assertJsonPath('supplier.phone', '044 2250 1234');

        $this->assertDatabaseHas('suppliers', [
            'google_place_id' => 'ChIJTestHikvisionChennai',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
        ]);

        // 3. Importing the same external supplier again reuses the existing record (no duplicates)
        $secondImport = $this->actingAs($admin)->postJson(route('suppliers.import-external'), $payload);
        $secondImport->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('supplier.id', $importRes->json('supplier.id'));

        $this->assertEquals(1, Supplier::where('google_place_id', 'ChIJTestHikvisionChennai')->count());
    }

    public function test_falls_back_to_openstreetmap_when_google_places_key_is_blank(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        Config::set('services.google.places_api_key', '');

        Http::fake([
            'photon.komoot.io/*' => Http::response(['features' => []], 200),
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'place_id' => 987654,
                    'name' => 'Sri Balaji Electricals & Cables',
                    'display_name' => 'Sri Balaji Electricals & Cables, Ambattur, Chennai, Tamil Nadu, India',
                    'type' => 'electronics',
                    'address' => [
                        'city' => 'Chennai',
                        'state' => 'Tamil Nadu',
                    ],
                    'extratags' => [
                        'phone' => '+91 98400 11223',
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($staff)->getJson(route('suppliers.external-search', ['q' => 'Balaji Electricals']));
        $res->assertOk()
            ->assertJsonPath('source', 'directory')
            ->assertJsonPath('results.0.name', 'Sri Balaji Electricals & Cables')
            ->assertJsonPath('results.0.phone', '+91 98400 11223');
    }
}
