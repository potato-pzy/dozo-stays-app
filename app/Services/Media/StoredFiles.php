<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Answers "can this stored file still be served?" for public payloads.
 *
 * On a local disk the answer is a cheap stat, and it matters: hosts without
 * persistent storage (e.g. Render's free plan) lose uploaded files on every
 * restart while the database keeps pointing at them. Remote object storage
 * (S3, R2, MinIO) keeps files, and checking each one would cost a network
 * round trip per image on every feed request, so those are trusted; the
 * serving routes still answer 404 for a file that is really gone.
 */
final class StoredFiles
{
    /** @var array<string, bool> */
    private array $localDisks = [];

    public function available(string $disk, ?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        if (! $this->isLocal($disk)) {
            return true;
        }

        try {
            return Storage::disk($disk)->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    private function isLocal(string $disk): bool
    {
        return $this->localDisks[$disk] ??= config("filesystems.disks.{$disk}.driver") === 'local';
    }
}
