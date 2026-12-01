<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SupplierDirectorySearchService
{
    /**
     * Search real-world suppliers of all types via Google Places API (New),
     * falling back to Photon + OpenStreetMap Nominatim when no Google key is configured.
     *
     * @return array{source: string, results: array<int, array<string, mixed>>}
     */
    public function search(string $query, int $limit = 8): array
    {
        $cleanQuery = trim($query);
        if (mb_strlen($cleanQuery) < 2) {
            return ['source' => 'none', 'results' => []];
        }

        $cacheKey = 'supplier_dir_v2:' . md5(mb_strtolower($cleanQuery) . '|' . $limit);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['results'])) {
            return $cached;
        }

        $googleKey = trim((string) config('services.google.places_api_key'));

        if ($googleKey !== '') {
            $googleResults = $this->searchGooglePlaces($cleanQuery, $googleKey, $limit);
            if (!empty($googleResults)) {
                $payload = ['source' => 'google', 'results' => $googleResults];
                Cache::put($cacheKey, $payload, now()->addMinutes(10));
                return $payload;
            }
        }

        $photonResults = $this->searchPhoton($cleanQuery, $limit);
        $osmResults = count($photonResults) < 3 ? $this->searchOpenStreetMap($cleanQuery, $limit) : [];

        $merged = collect(array_merge($photonResults, $osmResults))
            ->unique(fn (array $item) => mb_strtolower($item['name'] . '|' . $item['city']))
            ->take($limit)
            ->values()
            ->all();

        $payload = [
            'source'  => !empty($merged) ? 'directory' : ($googleKey !== '' ? 'google' : 'directory'),
            'results' => $merged,
        ];

        if (!empty($merged)) {
            Cache::put($cacheKey, $payload, now()->addMinutes(10));
        }

        return $payload;
    }

    private function httpClient(): PendingRequest
    {
        $client = Http::timeout(6);

        // On local Windows PHP setups without curl.cainfo/openssl.cafile configured,
        // prevent silent cURL error 60 while keeping strict TLS verification in production.
        if (app()->environment('local') && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile'))) {
            $client = $client->withOptions(['verify' => false]);
        }

        return $client;
    }

    /**
     * Query Google Places API (New) Text Search.
     *
     * @return array<int, array<string, mixed>>
     */
    private function searchGooglePlaces(string $query, string $apiKey, int $limit): array
    {
        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'X-Goog-Api-Key'   => $apiKey,
                    'X-Goog-FieldMask' => implode(',', [
                        'places.id',
                        'places.displayName',
                        'places.formattedAddress',
                        'places.nationalPhoneNumber',
                        'places.internationalPhoneNumber',
                        'places.websiteUri',
                        'places.addressComponents',
                        'places.primaryTypeDisplayName',
                    ]),
                ])
                ->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery'      => $query,
                    'maxResultCount' => max(1, min(10, $limit)),
                    'languageCode'   => 'en',
                ]);

            if (!$response->successful()) {
                Log::warning('Google Places supplier search returned non-2xx status', [
                    'status' => $response->status(),
                ]);
                return [];
            }

            $places = $response->json('places', []);
            if (!is_array($places)) {
                return [];
            }

            return collect($places)
                ->map(function (array $place): array {
                    $name = trim((string) ($place['displayName']['text'] ?? ''));
                    $address = trim((string) ($place['formattedAddress'] ?? ''));
                    $phone = trim((string) ($place['nationalPhoneNumber'] ?? $place['internationalPhoneNumber'] ?? ''));
                    $website = trim((string) ($place['websiteUri'] ?? ''));
                    $category = trim((string) ($place['primaryTypeDisplayName']['text'] ?? 'Supplier'));
                    [$city, $state] = $this->extractCityStateFromGoogle($place['addressComponents'] ?? []);

                    return [
                        'external_id'  => (string) ($place['id'] ?? ''),
                        'source'       => 'google',
                        'name'         => $name,
                        'company_name' => $name,
                        'phone'        => $phone,
                        'address'      => $address,
                        'city'         => $city,
                        'state'        => $state,
                        'website'      => $website,
                        'category'     => $category,
                    ];
                })
                ->filter(fn (array $item) => $item['name'] !== '')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('Google Places supplier search failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Query Photon POI search (handles partial business/shop names well).
     *
     * @return array<int, array<string, mixed>>
     */
    private function searchPhoton(string $query, int $limit): array
    {
        try {
            $response = $this->httpClient()
                ->withHeaders(['User-Agent' => 'PrecisionITSystems-CCTV-CRM/1.0'])
                ->get('https://photon.komoot.io/api/', [
                    'q'     => $query,
                    'limit' => max(1, min(10, $limit)),
                    'lat'   => '13.0827',
                    'lon'   => '80.2707',
                    'lang'  => 'en',
                ]);

            if (!$response->successful()) {
                return [];
            }

            $features = $response->json('features', []);
            if (!is_array($features)) {
                return [];
            }

            return collect($features)
                ->map(function (array $feature): array {
                    $p = $feature['properties'] ?? [];
                    $name = trim((string) ($p['name'] ?? ''));
                    $city = trim((string) ($p['city'] ?? $p['county'] ?? ''));
                    $state = trim((string) ($p['state'] ?? ''));
                    $street = trim((string) ($p['street'] ?? ''));
                    $postcode = trim((string) ($p['postcode'] ?? ''));
                    $country = trim((string) ($p['country'] ?? ''));
                    $address = implode(', ', array_filter([$street, $city, $state, $postcode, $country]));
                    $category = ucfirst(str_replace('_', ' ', (string) ($p['osm_value'] ?? $p['osm_key'] ?? 'Supplier')));

                    return [
                        'external_id'  => 'osm_' . ($p['osm_id'] ?? md5($name . $address)),
                        'source'       => 'osm',
                        'name'         => $name,
                        'company_name' => $name,
                        'phone'        => '',
                        'address'      => $address ?: $name,
                        'city'         => $city,
                        'state'        => $state,
                        'website'      => '',
                        'category'     => $category,
                    ];
                })
                ->filter(fn (array $item) => $item['name'] !== '')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('Photon supplier search failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Fallback business/place search via OpenStreetMap Nominatim.
     *
     * @return array<int, array<string, mixed>>
     */
    private function searchOpenStreetMap(string $query, int $limit): array
    {
        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'User-Agent'      => 'PrecisionITSystems-CCTV-CRM/1.0',
                    'Accept-Language' => 'en',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q'              => $query,
                    'format'         => 'jsonv2',
                    'addressdetails' => 1,
                    'extratags'      => 1,
                    'countrycodes'   => 'in',
                    'limit'          => max(1, min(10, $limit)),
                ]);

            if (!$response->successful()) {
                return [];
            }

            $rows = $response->json();
            if (!is_array($rows)) {
                return [];
            }

            return collect($rows)
                ->map(function (array $row): array {
                    $addr = $row['address'] ?? [];
                    $extra = $row['extratags'] ?? [];
                    $displayName = trim((string) ($row['display_name'] ?? ''));
                    $primaryName = trim((string) ($row['name'] ?? ''));
                    if ($primaryName === '' && $displayName !== '') {
                        $primaryName = trim(explode(',', $displayName)[0]);
                    }

                    $city = trim((string) ($addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['state_district'] ?? ''));
                    $state = trim((string) ($addr['state'] ?? ''));
                    $phone = trim((string) ($extra['phone'] ?? $extra['contact:phone'] ?? ''));
                    $website = trim((string) ($extra['website'] ?? $extra['contact:website'] ?? ''));
                    $category = ucfirst(str_replace('_', ' ', (string) ($row['type'] ?? $row['class'] ?? 'Supplier')));

                    return [
                        'external_id'  => 'osm_' . ($row['place_id'] ?? md5($displayName)),
                        'source'       => 'osm',
                        'name'         => $primaryName,
                        'company_name' => $primaryName,
                        'phone'        => $phone,
                        'address'      => $displayName,
                        'city'         => $city,
                        'state'        => $state,
                        'website'      => $website,
                        'category'     => $category,
                    ];
                })
                ->filter(fn (array $item) => $item['name'] !== '')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('OpenStreetMap Nominatim supplier search failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract locality and administrative area from Google addressComponents.
     *
     * @param  array<int, array<string, mixed>>  $components
     * @return array{0: string, 1: string}
     */
    private function extractCityStateFromGoogle(array $components): array
    {
        $city = '';
        $state = '';

        foreach ($components as $component) {
            $types = $component['types'] ?? [];
            $text = trim((string) ($component['longText'] ?? $component['shortText'] ?? ''));
            if ($text === '') {
                continue;
            }
            if ($city === '' && (in_array('locality', $types, true) || in_array('administrative_area_level_2', $types, true))) {
                $city = $text;
            }
            if ($state === '' && in_array('administrative_area_level_1', $types, true)) {
                $state = $text;
            }
        }

        return [$city, $state];
    }
}
