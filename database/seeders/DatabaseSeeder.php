<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Role::findOrCreate('admin');

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'username' => 'admin',
                'locale' => 'en',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole('admin');

        AppSetting::set('default_locale', 'nl');
        AppSetting::set('registration_enabled', '1');

        $this->call(EmailLayoutSeeder::class);
        $this->call(EmailTemplateSeeder::class);
        $this->call(LegalContentSeeder::class);
    }
}
