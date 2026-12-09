<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Comptes de démonstration (voir le README). Mot de passe commun : "password",
 * haché par le cast "hashed" du modèle User.
 */
class UserSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        $users = [
            ['name' => 'Admin Principal', 'email' => 'admin@example.com', 'role' => UserRole::Admin],
            ['name' => 'Awa Dossou', 'email' => 'awa@example.com', 'role' => UserRole::Member],
            ['name' => 'Koffi Mensah', 'email' => 'koffi@example.com', 'role' => UserRole::Member],
            ['name' => 'Inès Adjovi', 'email' => 'ines@example.com', 'role' => UserRole::Member],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [...$user, 'password' => self::PASSWORD, 'email_verified_at' => now()],
            );
        }
    }
}
