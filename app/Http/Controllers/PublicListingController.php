<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\UnitType;
use App\Services\Listings\PublicListingCatalog;
use App\Services\PublicPortal\PublicPortalMetadataResolver;
use Inertia\Inertia;
use Inertia\Response;

final class PublicListingController extends Controller
{
    public function __construct(
        private PublicListingCatalog $catalog,
        private PublicPortalMetadataResolver $metadata,
    ) {}

    public function pageIndex(): Response
    {
        $listings = $this->catalog->index();

        return Inertia::render('public/listings/index', [
            'listings' => $listings,
            'metadata' => $this->metadata->homepage(
                route('public.portal.index', absolute: false),
                $listings[0]['gallery'][0]['url'] ?? null,
            )->toArray(),
        ]);
    }

    public function pageShow(Property $property): Response
    {
        $listing = $this->catalog->property($property);

        return Inertia::render('public/listings/show', [
            'listing' => $listing,
            'metadata' => $this->metadata->property(
                $listing['name'],
                $listing['description'],
                route('public.portal.show', [
                    'property' => $property->public_slug,
                ], absolute: false),
                $listing['gallery'][0]['url'] ?? null,
            )->toArray(),
        ]);
    }

    public function pageUnitType(Property $property, UnitType $unitType): Response
    {
        $listing = $this->catalog->unitType($property, $unitType);

        return Inertia::render('public/listings/unit-type', [
            'listing' => $listing,
            'metadata' => $this->metadata->unitType(
                $listing['unit_type']['name'],
                $listing['property']['name'],
                $listing['unit_type']['description'],
                route('public.portal.unit-types.show', [
                    'property' => $property->public_slug,
                    'unitType' => $unitType->public_slug,
                ], absolute: false),
                $listing['unit_type']['gallery'][0]['url'] ?? null,
            )->toArray(),
        ]);
    }
}
