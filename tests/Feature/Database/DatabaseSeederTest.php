<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('creates the admin account once with a random password', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect($admin->email)->toBe(DatabaseSeeder::ADMIN_EMAIL)
        ->and(Hash::check('password', $admin->password))->toBeFalse();
});
