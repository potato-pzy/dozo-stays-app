<?php

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

it('shares platform registry data with every Inertia page', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = User::factory()->create();
    $user->assignRole('owner');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('platform.navigation')
            ->has('platform.workspaces')
            ->has('platform.settings')
            ->has('platform.dashboard')
            ->where('platform.settings', fn (Collection $settings): bool => $settings
                ->map(fn (array $page): array => [$page['key'], $page['group']])->take(6)->values()->all() === [
                    ['general', null],
                    ['payment-gateway', null],
                    ['profile', 'Account'],
                    ['reminders', 'Notifications'],
                    ['security', 'Account'],
                    ['mail', 'Notifications'],
                ])
            // About, Plugins and an "Integrations" heading are kept out of the menu.
            ->where('platform.settings', fn (Collection $settings): bool => $settings
                ->doesntContain(fn (array $page): bool => in_array($page['key'], ['about', 'plugins'], true)
                    || $page['group'] === 'Integrations'))
            ->where('platform.settings', fn (Collection $settings): bool => $settings
                ->doesntContain(fn (array $page): bool => $page['key'] === 'public-portal')));
});
