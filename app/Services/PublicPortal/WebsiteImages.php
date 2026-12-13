<?php

namespace App\Services\PublicPortal;

use App\Enums\WebsiteImageSlot;
use App\Models\Setting;
use App\Services\Media\StoredFiles;

/**
 * Resolves the public URL of each uploaded marketing-website image. The URL
 * carries a version derived from the stored path, so a replacement yields
 * a new URL (the asset route caches immutably).
 */
final class WebsiteImages
{
    public function __construct(private StoredFiles $storedFiles) {}

    /**
     * @return array<string, string|null> slot => URL, null when the website default applies
     */
    public function urls(): array
    {
        $urls = [];

        foreach (WebsiteImageSlot::cases() as $slot) {
            $urls[$slot->value] = $this->url($slot);
        }

        return $urls;
    }

    public function url(WebsiteImageSlot $slot): ?string
    {
        $path = Setting::get($slot->settingKey());
        $disk = (string) config('filesystems.default', 'local');

        // Uploads are validated as JPEG/PNG/WebP, and the asset route checks
        // the type again when serving, so only availability is checked here.
        if (! is_string($path) || ! $this->storedFiles->available($disk, $path)) {
            return null;
        }

        return route('branding.asset', [
            'asset' => $slot->asset(),
            'v' => substr(sha1($path), 0, 12),
        ]);
    }
}
