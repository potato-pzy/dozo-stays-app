<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Setting;
use App\Services\Listings\PublicListingCatalog;
use App\Services\PublicPortal\PublicPortalMetadataResolver;
use App\Services\PublicPortal\WebsiteImages;
use Illuminate\Http\JsonResponse;

/**
 * Read-only feed for the marketing website (see ADR-011). Everything here
 * is already public on the storefront; the website fetches it at runtime
 * so photo and section-image changes made in the app show up without a
 * website rebuild.
 */
final class WebsiteController extends Controller
{
    public function __construct(
        private PublicListingCatalog $catalog,
        private PublicPortalMetadataResolver $metadata,
        private WebsiteImages $images,
    ) {}

    public function site(): JsonResponse
    {
        return response()->json([
            'data' => [
                'name' => $this->metadata->homepage(route('public.portal.index', absolute: false))->siteName,
                'currency' => (string) Setting::get('currency'),
                'links' => [
                    'login' => route('login'),
                    'apply' => route('tenant-applications.create'),
                    'storefront' => route('public.portal.index'),
                ],
                'images' => $this->images->urls(),
            ],
        ]);
    }

    public function listings(): JsonResponse
    {
        return response()->json([
            'data' => array_map(
                fn (array $listing): array => $this->withLinks($listing),
                $this->catalog->index(),
            ),
        ]);
    }

    public function listing(Property $property): JsonResponse
    {
        return response()->json([
            'data' => $this->withLinks($this->catalog->property($property)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $listing
     * @return array<string, mixed>
     */
    private function withLinks(array $listing): array
    {
        $slug = (string) $listing['slug'];

        $listing['links'] = [
            'storefront' => route('public.portal.show', ['property' => $slug]),
            'apply' => route('tenant-applications.create', ['property' => $slug]),
        ];

        if (isset($listing['unit_types']) && is_array($listing['unit_types'])) {
            $listing['unit_types'] = array_map(fn (array $unitType): array => [
                ...$unitType,
                'links' => [
                    'apply' => route('tenant-applications.create', [
                        'property' => $slug,
                        'unit_type' => $unitType['slug'],
                    ]),
                ],
            ], $listing['unit_types']);
        }

        return $listing;
    }
}
