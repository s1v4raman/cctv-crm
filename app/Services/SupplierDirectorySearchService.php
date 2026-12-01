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

        $cacheKey = 'supplier_dir_v3:' . md5(mb_strtolower($cleanQuery) . '|' . $limit);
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
        $dirResults = array_merge($photonResults, $osmResults);
        $webResults = count($dirResults) < 3 ? $this->searchWebDirectory($cleanQuery, $limit) : [];

        $merged = collect(array_merge($dirResults, $webResults))
            ->unique(fn (array $item) => mb_strtolower($item['name'] . '|' . ($item['website'] ?: $item['city'])))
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
                        'external_id'       => (string) ($place['id'] ?? ''),
                        'source'            => 'google',
                        'name'              => $name,
                        'company_name'      => $name,
                        'contact_person'    => '',
                        'phone'             => $phone,
                        'email'             => '',
                        'gst_number'        => '',
                        'address'           => $address,
                        'city'              => $city,
                        'state'             => $state,
                        'website'           => $website,
                        'category'          => $category,
                        'google_search_url' => 'https://www.google.com/search?q=' . urlencode(trim($name . ' ' . $city)),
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
                    $city = trim((string) ($p['city'] ?? $p['county'] ?? $p['district'] ?? ''));
                    $state = trim((string) ($p['state'] ?? ''));
                    $houseNo = trim((string) ($p['housenumber'] ?? ''));
                    $street = trim((string) ($p['street'] ?? $p['locality'] ?? ''));
                    $postcode = trim((string) ($p['postcode'] ?? ''));
                    $country = trim((string) ($p['country'] ?? ''));
                    $address = implode(', ', array_filter([$houseNo, $street, $city, $state, $postcode, $country]));
                    $category = ucfirst(str_replace('_', ' ', (string) ($p['osm_value'] ?? $p['osm_key'] ?? 'Supplier')));

                    return [
                        'external_id'       => 'osm_' . ($p['osm_id'] ?? md5($name . $address)),
                        'source'            => 'osm',
                        'name'              => $name,
                        'company_name'      => $name,
                        'contact_person'    => '',
                        'phone'             => trim((string) ($p['phone'] ?? '')),
                        'email'             => trim((string) ($p['email'] ?? '')),
                        'gst_number'        => '',
                        'address'           => $address ?: $name,
                        'city'              => $city,
                        'state'             => $state,
                        'website'           => trim((string) ($p['website'] ?? '')),
                        'category'          => $category,
                        'google_search_url' => 'https://www.google.com/search?q=' . urlencode(trim($name . ' ' . $city)),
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
                    $phone = trim((string) ($extra['phone'] ?? $extra['contact:phone'] ?? $extra['mobile'] ?? ''));
                    $email = trim((string) ($extra['email'] ?? $extra['contact:email'] ?? ''));
                    $website = trim((string) ($extra['website'] ?? $extra['contact:website'] ?? $extra['url'] ?? ''));
                    $category = ucfirst(str_replace('_', ' ', (string) ($row['type'] ?? $row['class'] ?? 'Supplier')));

                    return [
                        'external_id'       => 'osm_' . ($row['place_id'] ?? md5($displayName)),
                        'source'            => 'osm',
                        'name'              => $primaryName,
                        'company_name'      => $primaryName,
                        'contact_person'    => '',
                        'phone'             => $phone,
                        'email'             => $email,
                        'gst_number'        => '',
                        'address'           => $displayName,
                        'city'              => $city,
                        'state'             => $state,
                        'website'           => $website,
                        'category'          => $category,
                        'google_search_url' => 'https://www.google.com/search?q=' . urlencode(trim($primaryName . ' ' . $city)),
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

    /**
     * Web directory fallback when Google Places API key is not configured
     * and map-based directories (Photon/OSM) have no match for a company/brand.
     *
     * @return array<int, array<string, mixed>>
     */
    private function searchWebDirectory(string $query, int $limit): array
    {
        try {
            $searchQuery = str_contains(mb_strtolower($query), 'india') ? $query : ($query . ' India');

            $response = $this->httpClient()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                ])
                ->asForm()
                ->post('https://html.duckduckgo.com/html/', [
                    'q' => $searchQuery,
                ]);

            if (!$response->successful()) {
                return [];
            }

            $html = (string) $response->body();
            if ($html === '') {
                return [];
            }

            preg_match_all('/<div[^>]+class="[^"]*result\b[^"]*"[^>]*>(.*?)<\/div>\s*<\/div>/is', $html, $blocks);
            $chunks = !empty($blocks[1]) ? $blocks[1] : [$html];

            $results = [];
            $seenDomains = [];
            $skipDomains = ['facebook.com', 'linkedin.com', 'instagram.com', 'youtube.com', 'twitter.com', 'x.com', 'wikipedia.org', 'pinterest.com'];

            foreach ($chunks as $chunk) {
                if (!preg_match('/<a[^>]+class="[^"]*result__a[^"]*"[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is', $chunk, $linkMatch)) {
                    continue;
                }

                $rawHref = html_entity_decode(trim($linkMatch[1]), ENT_QUOTES | ENT_HTML5);
                $rawTitle = trim(html_entity_decode(strip_tags($linkMatch[2]), ENT_QUOTES | ENT_HTML5));

                // Decode DuckDuckGo redirect URL if wrapped
                if (str_contains($rawHref, 'uddg=')) {
                    parse_str((string) parse_url($rawHref, PHP_URL_QUERY), $qs);
                    if (!empty($qs['uddg'])) {
                        $rawHref = (string) $qs['uddg'];
                    }
                } elseif (str_starts_with($rawHref, '//')) {
                    $rawHref = 'https:' . $rawHref;
                }

                if (!preg_match('#^https?://#i', $rawHref)) {
                    continue;
                }

                $host = strtolower((string) parse_url($rawHref, PHP_URL_HOST));
                $cleanHost = preg_replace('/^www\./', '', $host);
                if ($cleanHost === '' || in_array($cleanHost, $skipDomains, true) || isset($seenDomains[$cleanHost])) {
                    continue;
                }
                $seenDomains[$cleanHost] = true;

                $snippet = '';
                if (preg_match('/<a[^>]+class="[^"]*result__snippet[^"]*"[^>]*>(.*?)<\/a>/is', $chunk, $snipMatch)) {
                    $snippet = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($snipMatch[1]), ENT_QUOTES | ENT_HTML5)));
                }

                // Clean business name from page title
                $cleanName = preg_replace('/^(?:Contact(?:\s+Us|\s+Details)?\s*[|:\-]\s*)/i', '', $rawTitle);
                $cleanName = trim((string) preg_split('/\s*[\|\-–—:]\s*(?:Contact|Home|About|Official|IndiaMART|Justdial|Dial4Trade|Zauba|Company|Products)/i', (string) $cleanName)[0]);
                if ($cleanName === '' || mb_strlen($cleanName) < 2) {
                    $cleanName = ucfirst(explode('.', $cleanHost)[0]);
                }

                $phone = '';
                if (preg_match('/(?:\+91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}\b/', $snippet, $pm)) {
                    $phone = trim($pm[0]);
                }

                $email = '';
                if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $snippet, $em)) {
                    $email = strtolower($em[0]);
                }

                $gstin = '';
                if (preg_match('/\b\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]\b/', strtoupper($snippet), $gm)) {
                    $gstin = $gm[0];
                }

                $website = (parse_url($rawHref, PHP_URL_SCHEME) ?: 'https') . '://' . $host;

                $results[] = [
                    'external_id'       => 'web_' . md5($cleanHost),
                    'source'            => 'web',
                    'name'              => mb_substr($cleanName, 0, 120),
                    'company_name'      => mb_substr($cleanName, 0, 120),
                    'contact_person'    => '',
                    'phone'             => $phone,
                    'email'             => $email,
                    'gst_number'        => $gstin,
                    'address'           => mb_substr($snippet, 0, 220),
                    'city'              => '',
                    'state'             => '',
                    'website'           => $rawHref,
                    'category'          => 'Web Directory',
                    'google_search_url' => 'https://www.google.com/search?q=' . urlencode(trim($cleanName . ' ' . $query)),
                ];

                if (count($results) >= $limit) {
                    break;
                }
            }

            return $results;
        } catch (\Throwable $e) {
            Log::warning('Web directory supplier search failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Enrich supplier contact details (email, phone, GSTIN) from their public website if available.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public function enrichFromWebsite(array $item): array
    {
        $website = trim((string) ($item['website'] ?? ''));
        if ($website === '') {
            return $item;
        }

        if (!preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }

        $parsed = parse_url($website);
        $host = strtolower((string) ($parsed['host'] ?? ''));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true)) {
            return $item;
        }

        $email = trim((string) ($item['email'] ?? ''));
        $phone = trim((string) ($item['phone'] ?? ''));
        $gstin = trim((string) ($item['gst_number'] ?? ''));

        if ($email !== '' && $phone !== '' && $gstin !== '') {
            return $item;
        }

        $baseUrl = ($parsed['scheme'] ?? 'https') . '://' . $host . (!empty($parsed['port']) ? ':' . $parsed['port'] : '');
        $urlsToCheck = array_values(array_unique([$website, $baseUrl . '/contact', $baseUrl . '/contact-us']));

        foreach ($urlsToCheck as $url) {
            if ($email !== '' && $phone !== '' && $gstin !== '') {
                break;
            }
            try {
                $response = $this->httpClient()
                    ->timeout(4)
                    ->withHeaders(['User-Agent' => 'PrecisionITSystems-CCTV-CRM/1.0'])
                    ->get($url);

                if (!$response->successful()) {
                    continue;
                }

                $body = (string) $response->body();
                if ($body === '') {
                    continue;
                }

                $text = strip_tags(preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $body) ?? $body);

                if ($email === '' && preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $body, $emailMatches)) {
                    foreach ($emailMatches[0] as $candidate) {
                        $lower = strtolower($candidate);
                        if (!preg_match('/\.(png|jpg|jpeg|gif|svg|webp|css|js)$/', $lower)
                            && !str_contains($lower, 'example.com')
                            && !str_contains($lower, 'sentry.io')
                            && !str_contains($lower, 'wixpress.com')) {
                            $email = $lower;
                            break;
                        }
                    }
                }

                if ($gstin === '' && preg_match('/\b\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]\b/', strtoupper($text), $gstMatch)) {
                    $gstin = $gstMatch[0];
                }

                if ($phone === '' && preg_match('/(?:\+91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}\b/', $text, $phoneMatch)) {
                    $phone = trim($phoneMatch[0]);
                }
            } catch (\Throwable $e) {
                Log::debug('Supplier website enrichment skipped: ' . $e->getMessage());
            }
        }

        $item['website'] = $website;
        if ($email !== '') {
            $item['email'] = $email;
        }
        if ($phone !== '') {
            $item['phone'] = $phone;
        }
        if ($gstin !== '') {
            $item['gst_number'] = $gstin;
        }

        return $item;
    }
}
