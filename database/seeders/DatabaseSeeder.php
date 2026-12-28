<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // User de test
        User::factory()->create([
            'name' => 'Test User',
            'nom' => 'Test',
            'email' => 'test@example.com',
            'mot_de_passe' => Hash::make('password'),
            'role' => 'administrateur',
            'actif' => true,
            'doit_changer_mdp' => false,
        ]);

        // Données de la bibliothèque
        $this->call(BibliothequeSeeder::class);
    }
}
