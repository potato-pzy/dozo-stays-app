<?php

use App\Enums\InvoiceStatus;
use App\Enums\PropertyRentalMode;
use App\Enums\UnitStatus;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Role as RoleModel;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantApplication;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Notifications\UserInvitation;
use App\Services\Payments\PaymentQrPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/*
 * Regressions found by the cross-site QA pass (website ↔ app): rate limits,
 * account takeover paths, the public application form, tenant payments and
 * the availability the marketing website shows.
 */

uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Storage::fake('local');
    config(['filesystems.default' => 'local']);
    RateLimiter::clear('public-apply|127.0.0.1');
    $this->owner = User::factory()->owner()->create();
});

/**
 * @return array{0: Property, 1: UnitType, 2: Unit}
 */
function qaPublishedListing(): array
{
    $property = Property::factory()->create(['rental_mode' => PropertyRentalMode::Unit]);
    $unitType = UnitType::factory()->for($property)->create();
    $unit = Unit::factory()->for($property)->create(['unit_type_id' => $unitType->id]);

    test()->actingAs(test()->owner)
        ->patch(route('properties.unit-types.publication.update', [$property, $unitType]), ['is_published' => true]);
    test()->actingAs(test()->owner)
        ->patch(route('properties.publication.update', $property), ['is_published' => true]);
    auth()->logout();

    return [$property->refresh(), $unitType->refresh(), $unit];
}

describe('rate limits', function () {
    it('keeps a separate budget per public surface', function () {
        // A visitor whose website tabs used up the feed budget can still apply.
        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/v1/website/site');
        }

        $this->getJson('/api/v1/website/site')->assertStatus(429);
        $this->get('/apply')->assertOk();
    });
});

describe('user accounts', function () {
    it('does not let a non-owner with users.update edit the owner', function () {
        $role = RoleModel::findOrCreate('qa-user-admin');
        $role->givePermissionTo(['users.view', 'users.update']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $this->actingAs($admin)->put(route('users.update', $this->owner), [
            'name' => 'Taken over',
            'email' => 'attacker@example.com',
            'is_active' => true,
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('users.reset-password', $this->owner))->assertForbidden();

        expect($this->owner->fresh()->email)->not->toBe('attacker@example.com');
    });

    it('finishes a pending invitation when the invitee uses forgot password', function () {
        Notification::fake();
        RoleModel::findOrCreate('staff');

        $this->actingAs($this->owner)->post(route('users.store'), [
            'name' => 'Invited Staff',
            'email' => 'invited@example.com',
            'roles' => ['staff'],
        ]);
        auth()->logout();

        $user = User::where('email', 'invited@example.com')->firstOrFail();
        Notification::assertSentTo($user, UserInvitation::class);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'invited@example.com',
            'password' => 'a-new-password-123',
            'password_confirmation' => 'a-new-password-123',
        ])->assertSessionHasNoErrors();

        $user->refresh();

        expect($user->is_active)->toBeTrue()
            ->and($user->invited_at)->toBeNull()
            ->and($user->email_verified_at)->not->toBeNull();
    });
});

describe('public application form', function () {
    it('requires consent on the server', function () {
        $this->post('/apply', ['name' => 'QA', 'phone' => '+919812345678'])
            ->assertSessionHasErrors('consent');

        expect(TenantApplication::count())->toBe(0);
    });

    it('rejects a room that belongs to another property, and unpublished listings', function () {
        [$property] = qaPublishedListing();
        [, $otherRoom] = qaPublishedListing();
        $draft = Property::factory()->create();

        $this->post('/apply', [
            'name' => 'QA', 'phone' => '+919812345678', 'consent' => '1',
            'property_id' => $property->id, 'unit_type_id' => $otherRoom->id,
        ])->assertSessionHasErrors('unit_type_id');

        $this->post('/apply', [
            'name' => 'QA', 'phone' => '+919812345678', 'consent' => '1',
            'property_id' => $draft->id,
        ])->assertSessionHasErrors('property_id');
    });

    it('does not reveal which emails have accounts', function () {
        $this->post('/apply', [
            'name' => 'QA', 'phone' => '+919812345678', 'consent' => '1',
            'email' => $this->owner->email,
        ])->assertSessionHasNoErrors();
    });

    it('treats array query params as missing instead of failing', function () {
        $application = TenantApplication::factory()->create();

        $this->get('/apply?property[]=x&unit_type[]=y')->assertOk();
        $this->get("/apply/{$application->uuid}?token[]=a")->assertNotFound();
    });

    it('explains an email clash at conversion instead of failing', function () {
        $application = TenantApplication::factory()->create(['email' => $this->owner->email]);
        $this->post("/apply/{$application->uuid}/receipt?token={$application->access_token}", [
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ]);

        $this->actingAs($this->owner)
            ->post(route('tenants.applications.convert', $application), ['send_invite' => '1'])
            ->assertSessionHasErrors('email');

        expect($application->fresh()->status->value)->toBe('pending');
    });

    it('returns 404 for a non-numeric id in an admin URL', function () {
        $this->actingAs($this->owner)->get('/tenants/applications/not-a-number')->assertNotFound();
    });
});

describe('tenant payments', function () {
    function qaTenantInvoice(): array
    {
        $tenantUser = User::factory()->create();
        $tenant = Tenant::factory()->withUser($tenantUser)->create();
        $lease = Lease::factory()->create(['primary_tenant_id' => $tenant->id]);
        $invoice = Invoice::factory()->create([
            'lease_id' => $lease->id,
            'total' => 1_500_000,
            'amount_paid' => 0,
            'status' => InvoiceStatus::Pending,
        ]);

        return [$tenantUser, $invoice];
    }

    it('lets the tenant view the proof they uploaded, but not other tenants', function () {
        [$tenantUser, $invoice] = qaTenantInvoice();
        [$otherUser] = qaTenantInvoice();

        $this->actingAs($tenantUser)->post(route('portal.billing.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 1_500_000,
            'payment_method' => 'transfer',
            'paid_at' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertSessionHasNoErrors();

        $payment = $invoice->payments()->sole();
        $proof = $payment->proofs->sole();

        $this->actingAs($tenantUser)->get(route('payments.proof', [$payment, $proof]))->assertOk();
        $this->actingAs($otherUser)->get(route('payments.proof', [$payment, $proof]))->assertForbidden();
        auth()->logout();
        $this->get(route('payments.proof', [$payment, $proof]))->assertRedirect(route('login'));
    });

    it('refuses payment dates in the future', function () {
        [$tenantUser, $invoice] = qaTenantInvoice();

        $this->actingAs($tenantUser)->post(route('portal.billing.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 1_000,
            'payment_method' => 'transfer',
            'paid_at' => now()->addYears(5)->toDateString(),
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertSessionHasErrors('paid_at');
    });

    it('answers a payment already covered by a pending one with a field error', function () {
        [$tenantUser, $invoice] = qaTenantInvoice();
        Payment::factory()->pending()->create(['invoice_id' => $invoice->id, 'amount' => 1_500_000]);

        $this->actingAs($tenantUser)->post(route('portal.billing.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 1_500_000,
            'payment_method' => 'transfer',
            'paid_at' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertSessionHasErrors('amount');
    });

    it('lets the owner set the UPI details behind the payment QR', function () {
        $this->actingAs($this->owner)->patch(route('settings.payment-gateway.manual.update'), [
            'upi_id' => 'dozo@okaxis',
            'account_name' => 'Dozo Stays Pvt Ltd',
            'account_number' => '',
            'booking_amount' => '1500',
            'instructions' => '',
        ])->assertSessionHasNoErrors();

        expect(Setting::get('signup_upi_id'))->toBe('dozo@okaxis')
            ->and(Setting::get('signup_booking_amount'))->toBe('1500');

        $qr = app(PaymentQrPayload::class)->build('1500', 'INR', 'APP-1');

        expect($qr)->toContain('pa=dozo%40okaxis')->toContain('pn=Dozo%20Stays%20Pvt%20Ltd');

        $this->actingAs($this->owner)->patch(route('settings.payment-gateway.manual.update'), [
            'upi_id' => 'not a upi id',
            'booking_amount' => '1500',
        ])->assertSessionHasErrors('upi_id');
    });
});

describe('website availability', function () {
    it('counts free beds in shared rooms, not just free rooms', function () {
        [$property, $unitType, $unit] = qaPublishedListing();
        $unit->update(['capacity' => 3]);
        $second = Unit::factory()->for($property)->create(['unit_type_id' => $unitType->id, 'capacity' => 2]);

        $inventory = fn (): array => $this->getJson("/api/v1/website/listings/{$property->public_slug}")
            ->json('data.unit_types.0.inventory');

        expect($inventory())->toMatchArray([
            'total_beds' => 5, 'available_beds' => 5, 'available_units' => 2, 'shared' => true,
        ]);

        // One resident moves into the triple room: 2 of its 3 beds stay open.
        $lease = Lease::factory()->create(['unit_id' => $unit->id, 'property_id' => $property->id]);
        $lease->tenants()->sync([$lease->primary_tenant_id => ['is_primary' => true]]);

        expect($inventory())->toMatchArray([
            'total_beds' => 5, 'available_beds' => 4, 'available_units' => 2,
        ]);

        // The double room is filled by two residents: the room is gone.
        $full = Lease::factory()->create(['unit_id' => $second->id, 'property_id' => $property->id]);
        $full->tenants()->sync([
            $full->primary_tenant_id => ['is_primary' => true],
            Tenant::factory()->create()->id => ['is_primary' => false],
        ]);

        expect($inventory())->toMatchArray([
            'total_beds' => 5, 'available_beds' => 2, 'available_units' => 1,
        ])->and($this->getJson("/api/v1/website/listings/{$property->public_slug}")->json('data.inventory'))
            ->toMatchArray(['total_beds' => 5, 'available_beds' => 2]);
    });

    it('does not count a unit marked Occupied by hand as available', function () {
        [$property, , $unit] = qaPublishedListing();

        $available = fn (): int => $this->getJson("/api/v1/website/listings/{$property->public_slug}")
            ->json('data.inventory.available_units');

        expect($available())->toBe(1);

        $unit->update(['status' => UnitStatus::Occupied]);

        expect($available())->toBe(0);
    });
});

it('sends baseline security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});
