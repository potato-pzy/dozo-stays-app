<?php

use App\Enums\TenantApplicationStatus;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\TenantApplication;
use App\Models\User;
use App\Notifications\TenantInvitation;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Storage::fake('local');
});

function applicationPayload(array $overrides = []): array
{
    return [
        'name' => 'Budi Santoso',
        'phone' => '+919812345678',
        'email' => 'budi@example.com',
        'consent' => '1',
        ...$overrides,
    ];
}

describe('guest signup', function () {
    it('creates an application with a token link', function () {
        $response = $this->post('/apply', applicationPayload());

        $response->assertRedirect();

        $application = TenantApplication::first();
        expect($application)->not->toBeNull()
            ->and($application->status)->toBe(TenantApplicationStatus::Pending)
            ->and($application->access_token)->not->toBeEmpty();

        $response->assertRedirectContains($application->uuid);
    });

    it('stores an optional receipt at signup', function () {
        $this->post('/apply', [
            ...applicationPayload(),
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        expect(TenantApplication::first()->hasReceipt())->toBeTrue();
    });

    it('shows the status page only with a valid token', function () {
        $application = TenantApplication::factory()->create();

        $this->get("/apply/{$application->uuid}")
            ->assertNotFound();

        $this->get("/apply/{$application->uuid}?token={$application->access_token}")
            ->assertOk();
    });

    it('accepts a receipt upload via the token link', function () {
        $application = TenantApplication::factory()->create();

        $this->post("/apply/{$application->uuid}/receipt?token={$application->access_token}", [
            'receipt' => UploadedFile::fake()->create('receipt.png', 100, 'image/png'),
        ])->assertRedirect();

        expect($application->fresh()->hasReceipt())->toBeTrue();
    });

    it('rejects receipt upload without a token', function () {
        $application = TenantApplication::factory()->create();

        $this->post("/apply/{$application->uuid}/receipt", [
            'receipt' => UploadedFile::fake()->create('receipt.png', 100, 'image/png'),
        ])->assertNotFound();
    });
});

describe('review inbox', function () {
    it('redirects unauthenticated users to login', function () {
        $this->get(route('tenants.applications.index'))->assertRedirect('login');
    });

    it('allows owner to list and open applications', function () {
        $owner = User::factory()->owner()->create();
        $application = TenantApplication::factory()->create();

        $this->actingAs($owner)
            ->get(route('tenants.applications.index'))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('tenants.applications.show', $application))
            ->assertOk();
    });

    it('converts an application with receipt into a tenant', function () {
        $owner = User::factory()->owner()->create();
        $application = TenantApplication::factory()->create([
            'email' => 'convert-me@example.com',
        ]);

        $this->post("/apply/{$application->uuid}/receipt?token={$application->access_token}", [
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $response = $this->actingAs($owner)
            ->post(route('tenants.applications.convert', $application), ['send_invite' => false]);

        $tenant = Tenant::where('phone', $application->phone)->first();

        expect($tenant)->not->toBeNull()
            ->and($tenant->documents()->count())->toBe(1);

        $response->assertRedirect(route('tenants.show', $tenant));

        expect($application->fresh()->status)->toBe(TenantApplicationStatus::Converted)
            ->and($application->fresh()->converted_tenant_id)->toBe($tenant->id);
    });

    it('refuses conversion without a receipt', function () {
        $owner = User::factory()->owner()->create();
        $application = TenantApplication::factory()->create();

        $this->actingAs($owner)
            ->post(route('tenants.applications.convert', $application))
            ->assertStatus(422);

        expect(Tenant::where('phone', $application->phone)->exists())->toBeFalse();
    });
});

describe('manager and admin visibility', function () {
    it('lets an assigned admin list, open, and convert with invitation', function () {
        Notification::fake();

        $property = Property::factory()->create();
        $admin = User::factory()->admin()->create();
        $admin->properties()->attach($property);

        $application = TenantApplication::factory()->create([
            'property_id' => $property->id,
            'email' => 'invited@example.com',
        ]);

        $this->post("/apply/{$application->uuid}/receipt?token={$application->access_token}", [
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($admin)
            ->get(route('tenants.applications.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('tenants.applications.show', $application))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('tenants.applications.convert', $application), ['send_invite' => true])
            ->assertRedirect();

        $tenant = Tenant::where('phone', $application->phone)->firstOrFail();

        expect($tenant->user)->not->toBeNull()
            ->and($tenant->user->email)->toBe('invited@example.com')
            ->and($tenant->user->invited_at)->not->toBeNull();

        Notification::assertSentTo($tenant->user, TenantInvitation::class);
    });

    it('hides other properties from assigned managers', function () {
        $ownProperty = Property::factory()->create();
        $otherProperty = Property::factory()->create();
        $admin = User::factory()->admin()->create();
        $admin->properties()->attach($ownProperty);

        $visible = TenantApplication::factory()->create(['property_id' => $ownProperty->id]);
        $hidden = TenantApplication::factory()->create(['property_id' => $otherProperty->id]);

        $response = $this->actingAs($admin)->get(route('tenants.applications.index'));

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('tenants/applications/index')
            ->has('applications.data', 1));

        $this->actingAs($admin)
            ->get(route('tenants.applications.show', $hidden))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('tenants.applications.convert', $hidden))
            ->assertForbidden();

        expect($visible->fresh()->status)->toBe(TenantApplicationStatus::Pending);
    });

    it('forbids staff without tenant creation permission', function () {
        $staff = User::factory()->staff()->create();
        $application = TenantApplication::factory()->create();

        $this->actingAs($staff)
            ->get(route('tenants.applications.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('tenants.applications.show', $application))
            ->assertForbidden();
    });
});
