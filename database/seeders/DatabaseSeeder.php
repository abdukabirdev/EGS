<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public const string ADMIN_EMAIL = 'admin@egsgroup.com';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedAdmin();

        $this->call([HomePageSeeder::class, SitePagesSeeder::class, NewsSeeder::class, LegalPagesSeeder::class]);
    }

    /**
     * Create the admin account once, with a random password that is shown only now (change it on the profile page).
     */
    protected function seedAdmin(): void
    {
        if (User::query()->where('email', self::ADMIN_EMAIL)->exists()) {
            return;
        }

        $password = Str::password(16, symbols: false);

        User::query()->create([
            'name' => 'Admin',
            'email' => self::ADMIN_EMAIL,
            'password' => $password,
        ]);

        $this->command?->warn('Admin account: '.self::ADMIN_EMAIL.' / '.$password.' — save the password, it is not shown again.');
    }
}
