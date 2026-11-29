<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        $email = env('ADMIN_EMAIL', 'admin@hafenstube.test');
        if (! User::where('email', $email)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(16, symbols: false);
            User::create(['name' => 'Beheerder', 'email' => $email, 'password' => $password]);
            $this->command?->warn("Beheerder aangemaakt: {$email} / {$password}  (wijzig dit wachtwoord!)");
        }
    }
}
