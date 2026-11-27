<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('creates the admin account once with a random password', function () {
    config(['app.admin.password' => null]);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect($admin->email)->toBe(config('app.admin.email'))
        ->and(Hash::check('password', $admin->password))->toBeFalse();
});

test('creates the admin account with the login and the password from the environment', function () {
    config(['app.admin.email' => 'owner@example.com', 'app.admin.password' => 'S3cret-from-env']);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect($admin->email)->toBe('owner@example.com')
        ->and(Hash::check('S3cret-from-env', $admin->password))->toBeTrue();
});
