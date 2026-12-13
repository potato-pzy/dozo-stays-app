<?php

use App\Enums\PropertyRentalMode;
use App\Enums\WebsiteImageSlot;
use App\Models\Property;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Services\Media\MediaManager;
use App\Services\Media\StoredFiles;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The marketing website reads /api/v1/website/* at runtime (ADR-011).
 * These tests cover every way a change in the app must reach the website:
 * listing photos (add, replace, reorder, remove), publication state, the
 * website section images, cache revalidation, CORS, and the deep links the
 * website sends visitors back through.
 */

uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Storage::fake('local');
    config(['filesystems.default' => 'local']);
    $this->owner = User::factory()->owner()->create();
});

/**
 * @return array{0: Property, 1: UnitType}
 */
function publishedListing(string $name = 'Greenview Residency', string $unitTypeName = 'Single Room'): array
{
    $property = Property::factory()->create([
        'name' => $name,
        'rental_mode' => PropertyRentalMode::Unit,
    ]);
    $unitType = UnitType::factory()->for($property)->create(['name' => $unitTypeName]);
    Unit::factory()->for($property)->create(['unit_type_id' => $unitType->id]);

    test()->actingAs(test()->owner)
        ->patch(route('properties.unit-types.publication.update', [$property, $unitType]), ['is_published' => true])
        ->assertRedirect();
    test()->actingAs(test()->owner)
        ->patch(route('properties.publication.update', $property), ['is_published' => true])
        ->assertRedirect();

    auth()->logout();

    return [$property->refresh(), $unitType->refresh()];
}

function feedGalleryUrls(string $slug): array
{
    return collect(test()->getJson(route('api.v1.website.listings'))->json('data'))
        ->firstWhere('slug', $slug)['gallery'] ?? [];
}

describe('site feed', function () {
    it('describes the site, its links, and empty image slots by default', function () {
        $response = $this->getJson(route('api.v1.website.site'))
            ->assertOk()
            ->assertJsonPath('data.currency', 'INR')
            ->assertJsonPath('data.links.login', route('login'))
            ->assertJsonPath('data.links.apply', route('tenant-applications.create'))
            ->assertJsonPath('data.links.storefront', route('public.portal.index'));

        expect(array_keys($response->json('data.images')))
            ->toBe(array_map(fn (WebsiteImageSlot $slot) => $slot->value, WebsiteImageSlot::cases()))
            ->and(array_filter($response->json('data.images')))->toBe([]);
    });

    it('uses the public business name when one is set', function () {
        Setting::set('public_site_name', 'Dozo Stays Bengaluru');

        $this->getJson(route('api.v1.website.site'))
            ->assertJsonPath('data.name', 'Dozo Stays Bengaluru');
    });
});

describe('listing feed', function () {
    it('lists only published listings without private fields', function () {
        [$property, $unitType] = publishedListing();
        Property::factory()->create(['name' => 'Draft House', 'is_published' => false]);

        $response = $this->getJson(route('api.v1.website.listings'))->assertOk();

        expect($response->json('data'))->toHaveCount(1);
        $response
            ->assertJsonPath('data.0.slug', $property->public_slug)
            ->assertJsonPath('data.0.name', 'Greenview Residency')
            ->assertJsonPath('data.0.links.apply', route('tenant-applications.create', ['property' => $property->public_slug]))
            ->assertJsonPath('data.0.links.storefront', route('public.portal.show', $property->public_slug))
            ->assertJsonPath('data.0.unit_types.0.slug', $unitType->public_slug)
            ->assertJsonPath('data.0.unit_types.0.links.apply', route('tenant-applications.create', [
                'property' => $property->public_slug,
                'unit_type' => $unitType->public_slug,
            ]))
            ->assertJsonMissingPath('data.0.id')
            ->assertJsonMissingPath('data.0.phone');

        expect($response->json('data.0.unit_types.0.starting_prices'))->not->toBeEmpty();
    });

    it('serves a single published listing and 404s for drafts and unknown slugs', function () {
        [$property] = publishedListing();
        $draft = Property::factory()->create(['public_slug' => 'draft-house', 'is_published' => false]);

        $this->getJson(route('api.v1.website.listings.show', $property->public_slug))
            ->assertOk()
            ->assertJsonPath('data.slug', $property->public_slug);
        $this->getJson(route('api.v1.website.listings.show', $draft->public_slug))->assertNotFound();
        $this->getJson('/api/v1/website/listings/no-such-house')->assertNotFound();
    });

    it('drops a listing from the website as soon as it is unpublished', function () {
        [$property] = publishedListing();

        expect($this->getJson(route('api.v1.website.listings'))->json('data'))->toHaveCount(1);

        $this->actingAs($this->owner)
            ->patch(route('properties.publication.update', $property), ['is_published' => false])
            ->assertRedirect();
        auth()->logout();

        expect($this->getJson(route('api.v1.website.listings'))->json('data'))->toBe([]);
        $this->getJson(route('api.v1.website.listings.show', $property->public_slug))->assertNotFound();
    });
});

describe('listing photos reach the website', function () {
    it('publishes an uploaded photo as an absolute, loadable URL', function () {
        [$property] = publishedListing();
        $media = app(MediaManager::class)->store($property, 'photos', UploadedFile::fake()->image('front.jpg'));

        $gallery = feedGalleryUrls($property->public_slug);

        expect($gallery)->toHaveCount(1)
            ->and($gallery[0]['url'])->toStartWith(route('public.portal.media', $media).'?v=');

        $this->get($gallery[0]['url'])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    });

    it('gives a replaced photo a new URL even though the media id is kept', function () {
        [$property] = publishedListing();
        $manager = app(MediaManager::class);
        $media = $manager->store($property, 'photos', UploadedFile::fake()->image('old.jpg'));
        $before = feedGalleryUrls($property->public_slug)[0]['url'];

        $replaced = $manager->replace($media, UploadedFile::fake()->image('new.png'));
        $after = feedGalleryUrls($property->public_slug)[0]['url'];

        expect($replaced->id)->toBe($media->id)
            ->and($after)->not->toBe($before)
            ->and($after)->toStartWith(route('public.portal.media', $media).'?v=');
        $this->get($after)->assertOk()->assertHeader('Content-Type', 'image/png');
    });

    it('follows gallery reordering, so the website cover photo changes', function () {
        [$property] = publishedListing();
        $manager = app(MediaManager::class);
        $first = $manager->storeAtEnd($property, 'photos', UploadedFile::fake()->image('first.jpg'));
        $second = $manager->storeAtEnd($property, 'photos', UploadedFile::fake()->image('second.jpg'));

        expect(feedGalleryUrls($property->public_slug)[0]['url'])->toContain('/listings/media/'.$first->id.'?');

        $manager->reorder($property, 'photos', [$second->id, $first->id]);

        expect(feedGalleryUrls($property->public_slug)[0]['url'])->toContain('/listings/media/'.$second->id.'?');
    });

    it('removes a deleted photo from the website', function () {
        [$property] = publishedListing();
        $media = app(MediaManager::class)->store($property, 'photos', UploadedFile::fake()->image('gone.jpg'));
        $url = feedGalleryUrls($property->public_slug)[0]['url'];

        app(MediaManager::class)->remove($media);

        expect(feedGalleryUrls($property->public_slug))->toBe([]);
        $this->get($url)->assertNotFound();
    });

    it('exposes room-type photos alongside the property gallery', function () {
        [$property, $unitType] = publishedListing();
        app(MediaManager::class)->store($unitType, 'photos', UploadedFile::fake()->image('room.jpg'));

        $listing = $this->getJson(route('api.v1.website.listings.show', $property->public_slug))->json('data');

        expect($listing['unit_types'][0]['gallery'])->toHaveCount(1);
        $this->get($listing['unit_types'][0]['gallery'][0]['url'])->assertOk();
    });
});

describe('storage loss and caching', function () {
    it('leaves out photos whose files are gone, so the website never shows a broken image', function () {
        [$property, $unitType] = publishedListing();
        $manager = app(MediaManager::class);
        $lost = $manager->storeAtEnd($property, 'photos', UploadedFile::fake()->image('lost.jpg'));
        $kept = $manager->storeAtEnd($property, 'photos', UploadedFile::fake()->image('kept.jpg'));
        $roomPhoto = $manager->store($unitType, 'photos', UploadedFile::fake()->image('room.jpg'));

        // What a host without persistent storage does on restart: the rows
        // stay, the files do not.
        Storage::disk('local')->delete([$lost->path, $roomPhoto->path]);

        $listing = $this->getJson(route('api.v1.website.listings.show', $property->public_slug))->json('data');

        expect($listing['gallery'])->toHaveCount(1)
            ->and($listing['gallery'][0]['url'])->toContain('/listings/media/'.$kept->id.'?')
            ->and($listing['unit_types'][0]['gallery'])->toBe([]);
        $this->get(route('public.portal.media', $lost))->assertNotFound();
    });

    it('falls back to the website default when an uploaded section image file is gone', function () {
        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', WebsiteImageSlot::Hero->asset()), [
                'file' => UploadedFile::fake()->image('hero.jpg', 1200, 600),
            ])
            ->assertRedirect();
        auth()->logout();
        expect($this->getJson(route('api.v1.website.site'))->json('data.images.hero'))->not->toBeNull();

        Storage::disk('local')->delete((string) Setting::get(WebsiteImageSlot::Hero->settingKey()));

        expect($this->getJson(route('api.v1.website.site'))->json('data.images.hero'))->toBeNull();
    });

    it('lets browsers cache a photo URL that names the current file, and nothing else', function () {
        [$property] = publishedListing();
        $manager = app(MediaManager::class);
        $media = $manager->store($property, 'photos', UploadedFile::fake()->image('front.jpg'));
        $current = feedGalleryUrls($property->public_slug)[0]['url'];

        $cached = $this->get($current)->assertOk();
        expect($cached->headers->get('Cache-Control'))->toContain('max-age=86400')
            ->and($cached->headers->get('Cache-Control'))->toContain('public')
            ->and($cached->headers->get('X-Content-Type-Options'))->toBe('nosniff');

        $manager->replace($media, UploadedFile::fake()->image('front-v2.jpg'));

        // The old URL now names a file that was replaced: serve, but never cache.
        expect($this->get($current)->assertOk()->headers->get('Cache-Control'))->toContain('no-store')
            ->and($this->get(route('public.portal.media', $media))->headers->get('Cache-Control'))->toContain('no-store')
            ->and($this->get(feedGalleryUrls($property->public_slug)[0]['url'])->headers->get('Cache-Control'))->toContain('max-age=86400');
    });

    it('trusts object storage without a network check per image', function () {
        config(['filesystems.disks.objects' => [
            'driver' => 's3',
            'key' => 'test',
            'secret' => 'test',
            'region' => 'auto',
            'bucket' => 'unreachable',
            'endpoint' => 'http://127.0.0.1:9',
            'use_path_style_endpoint' => true,
        ]]);

        $files = app(StoredFiles::class);

        expect($files->available('objects', 'media/photo.jpg'))->toBeTrue()
            ->and($files->available('objects', ''))->toBeFalse()
            ->and($files->available('local', 'media/missing.jpg'))->toBeFalse();
    });
});

describe('website section images', function () {
    it('lets the owner upload, replace, and restore each slot, and the feed follows', function () {
        $slot = WebsiteImageSlot::Hero;

        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', $slot->asset()), [
                'file' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        auth()->logout();

        $firstPath = Setting::get($slot->settingKey());
        $firstUrl = $this->getJson(route('api.v1.website.site'))->json('data.images.hero');

        expect($firstUrl)->toBe(route('branding.asset', ['asset' => 'website-hero', 'v' => substr(sha1($firstPath), 0, 12)]));
        $this->get($firstUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', $slot->asset()), [
                'file' => UploadedFile::fake()->image('hero-2.png', 1600, 900),
            ])
            ->assertRedirect();
        auth()->logout();

        $secondUrl = $this->getJson(route('api.v1.website.site'))->json('data.images.hero');

        expect($secondUrl)->not->toBe($firstUrl);
        Storage::disk('local')->assertMissing($firstPath);
        $this->get($secondUrl)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($this->owner)
            ->delete(route('public-portal.website.images.destroy', $slot->asset()))
            ->assertRedirect();
        auth()->logout();

        expect($this->getJson(route('api.v1.website.site'))->json('data.images.hero'))->toBeNull();
    });

    it('keeps every slot independent', function () {
        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', 'website-kitchen-banner'), [
                'file' => UploadedFile::fake()->image('banner.png'),
            ])
            ->assertRedirect();

        $images = $this->getJson(route('api.v1.website.site'))->json('data.images');

        expect($images['kitchen-banner'])->not->toBeNull()
            ->and(collect($images)->except('kitchen-banner')->filter()->all())->toBe([]);
    });

    it('rejects files that are not images or are too large', function () {
        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', 'website-hero'), [
                'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', 'website-hero'), [
                'file' => UploadedFile::fake()->image('huge.jpg')->size(6000),
            ])
            ->assertSessionHasErrors('file');

        expect(Setting::get('website_image_hero'))->toBe('');
    });

    it('accepts website images up to 5 MB', function () {
        $this->actingAs($this->owner)
            ->post(route('public-portal.website.images.update', 'website-hero'), [
                'file' => UploadedFile::fake()->image('big.jpg')->size(4500),
            ])
            ->assertSessionHasNoErrors();
    });

    it('only lets the owner manage website images', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('public-portal.website'))->assertForbidden();
        $this->actingAs($admin)
            ->post(route('public-portal.website.images.update', 'website-hero'), [
                'file' => UploadedFile::fake()->image('hero.jpg'),
            ])
            ->assertForbidden();
        $this->actingAs($admin)
            ->delete(route('public-portal.website.images.destroy', 'website-hero'))
            ->assertForbidden();
        auth()->logout();

        $this->get(route('public-portal.website'))->assertRedirect(route('login'));
        $this->post('/public-portal/website/images/website-hero')->assertRedirect(route('login'));
    });

    it('does not accept unknown slots', function () {
        $this->actingAs($this->owner)
            ->post('/public-portal/website/images/website-logo', [
                'file' => UploadedFile::fake()->image('x.jpg'),
            ])
            ->assertNotFound();
        $this->get('/branding/website-nope')->assertNotFound();
    });

    it('renders the website page with every slot for the owner', function () {
        config(['inertia.ssr.enabled' => false, 'services.website.url' => 'http://localhost:8443']);

        $this->actingAs($this->owner)
            ->get(route('public-portal.website'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public-portal/website')
                ->has('slots', count(WebsiteImageSlot::cases()))
                ->where('slots.0.asset', 'website-hero')
                ->where('slots.0.url', null)
                ->where('websiteUrl', 'http://localhost:8443')
                ->where('feedUrl', route('api.v1.website.site')));
    });
});

describe('caching and cross-origin access', function () {
    it('revalidates with an ETag and changes it when content changes', function () {
        [$property] = publishedListing();

        $first = $this->getJson(route('api.v1.website.listings'))->assertOk();
        $etag = $first->headers->get('ETag');

        expect($etag)->not->toBeNull()
            ->and($first->headers->get('Cache-Control'))->toContain('max-age=0');

        $this->getJson(route('api.v1.website.listings'), ['If-None-Match' => $etag])->assertStatus(304);

        app(MediaManager::class)->store($property, 'photos', UploadedFile::fake()->image('new.jpg'));

        $changed = $this->getJson(route('api.v1.website.listings'), ['If-None-Match' => $etag])->assertOk();

        expect($changed->headers->get('ETag'))->not->toBe($etag);
    });

    it('allows the website origin to read the feed from a browser', function () {
        config(['cors.allowed_origins' => ['http://localhost:8443']]);

        $this->getJson(route('api.v1.website.site'), ['Origin' => 'http://localhost:8443'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8443');

        $this->call('OPTIONS', route('api.v1.website.listings'), server: [
            'HTTP_ORIGIN' => 'http://localhost:8443',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8443');
    });

    it('does not grant other origins when the allow-list is set', function () {
        config(['cors.allowed_origins' => ['http://localhost:8443']]);

        $response = $this->getJson(route('api.v1.website.site'), ['Origin' => 'https://evil.example']);

        // A single allowed origin is always echoed; browsers then refuse the
        // response for any other origin because the header does not match.
        expect($response->headers->get('Access-Control-Allow-Origin'))
            ->not->toBe('https://evil.example')
            ->not->toBe('*');
    });

    it('keeps the app itself out of CORS', function () {
        $response = $this->get('/login', ['Origin' => 'https://evil.example']);

        expect($response->headers->get('Access-Control-Allow-Origin'))->toBeNull();
    });
});

describe('deep links from the website into the app', function () {
    it('preselects the property and room type on the apply form', function () {
        config(['inertia.ssr.enabled' => false]);
        [$property, $unitType] = publishedListing();

        $this->get(route('tenant-applications.create', [
            'property' => $property->public_slug,
            'unit_type' => $unitType->public_slug,
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/apply/index')
                ->where('preselected.property_id', (string) $property->id)
                ->where('preselected.unit_type_id', (string) $unitType->id)
                ->where('preselected.notes', ''));
    });

    it('pre-fills a visit request and ignores unknown or unpublished slugs', function () {
        config(['inertia.ssr.enabled' => false]);
        [$property] = publishedListing();
        $draft = Property::factory()->create(['public_slug' => 'draft-house', 'is_published' => false]);

        $this->get(route('tenant-applications.create', ['property' => $draft->public_slug, 'intent' => 'visit']))
            ->assertInertia(fn ($page) => $page
                ->where('preselected.property_id', '')
                ->where('preselected.unit_type_id', '')
                ->where('preselected.notes', 'I would like to schedule a visit before booking.'));

        $this->get(route('tenant-applications.create', ['property' => $property->public_slug, 'unit_type' => 'nope']))
            ->assertInertia(fn ($page) => $page
                ->where('preselected.property_id', (string) $property->id)
                ->where('preselected.unit_type_id', ''));
    });

    it('accepts an application started from a website deep link', function () {
        [$property, $unitType] = publishedListing();

        $this->post(route('tenant-applications.store'), [
            'property_id' => $property->id,
            'unit_type_id' => $unitType->id,
            'name' => 'Asha Rao',
            'phone' => '+919876543210',
            'email' => 'asha@example.com',
            'notes' => 'I would like to schedule a visit before booking.',
            'consent' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('tenant_applications', [
            'property_id' => $property->id,
            'unit_type_id' => $unitType->id,
            'name' => 'Asha Rao',
            'status' => 'pending',
        ]);
    });
});
