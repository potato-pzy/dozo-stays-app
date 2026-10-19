<?php

use App\Models\Setting;
use App\Models\User;

test('install command creates owner account and settings', function () {
    $this->artisan('app:install')
        ->expectsQuestion('What is the name of this installation?', 'Arjun Residency')
        ->expectsQuestion('What country is this installation for?', 'IN')
        ->expectsQuestion('What is the application URL?', 'http://localhost')
        ->expectsQuestion('What timezone should be used?', 'Asia/Kolkata')
        ->expectsQuestion('What is the owner\'s name?', 'Arjun')
        ->expectsQuestion('What is the owner\'s email address?', 'arjun@openkos.com')
        ->expectsQuestion('Choose a password for the owner account', 'password123')
        ->expectsQuestion('Confirm the password', 'password123')
        ->assertSuccessful();

    $user = User::first();

    expect($user)->not->toBeNull();
    expect($user->name)->toBe('Arjun');
    expect($user->email)->toBe('arjun@openkos.com');
    expect($user->hasRole('owner'))->toBeTrue();

    expect(Setting::get('site_name'))->toBe('Arjun Residency');
    expect(Setting::get('country_code'))->toBe('IN');
    expect(Setting::get('locale'))->toBe('en');
    expect(Setting::get('currency'))->toBe('INR');
    expect(Setting::get('supported_currencies'))->toBe(['INR']);
    expect(Setting::get('timezone'))->toBe('Asia/Kolkata');
});

test('install command stores other country defaults', function () {
    $this->artisan('app:install')
        ->expectsQuestion('What is the name of this installation?', 'My Boarding')
        ->expectsQuestion('What country is this installation for?', 'XX')
        ->expectsQuestion('What is the application URL?', 'http://localhost')
        ->expectsQuestion('What timezone should be used?', 'UTC')
        ->expectsQuestion('What is the owner\'s name?', 'John')
        ->expectsQuestion('What is the owner\'s email address?', 'john@example.com')
        ->expectsQuestion('Choose a password for the owner account', 'password123')
        ->expectsQuestion('Confirm the password', 'password123')
        ->assertSuccessful();

    expect(Setting::get('site_name'))->toBe('My Boarding');
    expect(Setting::get('country_code'))->toBe('XX');
    expect(Setting::get('currency'))->toBe('USD');
    expect(Setting::get('supported_currencies'))->toBe(['USD']);
    expect(Setting::get('timezone'))->toBe('UTC');
});

test('install command fails when users already exist', function () {
    User::factory()->create();

    $this->artisan('app:install')
        ->expectsOutput('Users already exist. Installation has already been completed.')
        ->assertFailed();
});
