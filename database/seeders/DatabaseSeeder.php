<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedAdmin();

        $this->call([HomePageSeeder::class, SitePagesSeeder::class, NewsSeeder::class, LegalPagesSeeder::class, SeoContentSeeder::class]);
    }

    /**
     * Create the admin account once. Its login and password are taken from ADMIN_EMAIL and ADMIN_PASSWORD of the
     * .env file; without a password a random one is generated and shown only now (change it on the profile page).
     */
    protected function seedAdmin(): void
    {
        $email = (string) config('app.admin.email');

        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $configuredPassword = config('app.admin.password');
        $password = filled($configuredPassword) ? (string) $configuredPassword : Str::password(16, symbols: false);

        User::query()->create([
            'name' => 'Admin',
            'email' => $email,
            'password' => $password,
        ]);

        if (blank($configuredPassword)) {
            $this->command?->warn("Admin account: {$email} / {$password} — save the password, it is not shown again.");
        } else {
            $this->command?->info("Admin account created: {$email} (the password is ADMIN_PASSWORD from .env).");
        }
    }
}
