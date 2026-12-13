<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Property;
use App\Models\UnitType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PublicListingMediaController extends Controller
{
    /**
     * Seconds a versioned photo URL may be cached. Replacing the file changes
     * the version, so this only bounds how long an unpublished listing's
     * photo can linger in a browser cache.
     */
    private const VERSIONED_MAX_AGE = 86400;

    public function show(Request $request, Media $media): StreamedResponse
    {
        abort_unless($media->collection === 'photos', 404);

        $owner = $media->mediable;
        abort_unless($owner instanceof Property || $owner instanceof UnitType, 404);

        $isPublic = $owner instanceof Property
            ? $this->isPublicProperty($owner)
            : $this->isPublicUnitType($owner);

        abort_unless($isPublic, 404);

        $storage = Storage::disk((string) $media->disk);
        abort_unless($storage->exists($media->path), 404);

        // Gallery URLs carry ?v= (a hash of the stored path); only a URL naming
        // the current file is cacheable, so a stale version is never pinned.
        $isCurrentVersion = $request->query('v') === substr(sha1((string) $media->path), 0, 12);

        return $storage->response($media->path, $media->original_name, [
            'Cache-Control' => $isCurrentVersion
                ? 'public, max-age='.self::VERSIONED_MAX_AGE.', immutable'
                : 'no-store',
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isPublicProperty(Property $property): bool
    {
        return $property->isPubliclyVisible();
    }

    private function isPublicUnitType(UnitType $unitType): bool
    {
        $property = $unitType->property;

        return $unitType->is_active
            && $unitType->is_published
            && filled($unitType->public_slug)
            && $unitType->isViablePublicOffering()
            && $property instanceof Property
            && $property->rental_mode->supportsUnitInventory()
            && $this->isPublicProperty($property);
    }
}
