<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);
        if (app()->isLocal()) {
            $this->call(DemoSeeder::class);
        }

        ['email' => $email, 'password' => $password] = config('site.admin');
        if ($email && $password) {
            User::firstOrCreate(['email' => $email], ['name' => 'Admin', 'password' => $password]);
        } elseif (User::doesntExist()) {
            $this->command?->warn('No dashboard account yet. Run: php artisan site:admin');
        }
    }
}
