<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Créer un administrateur par défaut
        User::create([
            'username' => 'admin',
            'email' => 'admin@jexu.com',
            'password' => Hash::make('admin123'),
            'is_admin' => true,
            'coins' => 10000,
            'level' => 5,
            'wins' => 100,
            'losses' => 0,
            'draws' => 0,
        ]);

        $this->command->info('✓ Utilisateur admin créé:');
        $this->command->info('  Username: admin');
        $this->command->info('  Password: admin123');
        $this->command->warn('  ⚠️  Changez ce mot de passe en production !');
    }
}
