<?php

namespace Database\Seeders;

use App\Models\Prenda;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['email' => 'admin@tienda.test']);
        $admin->forceFill([
            'name' => 'Administrador Tienda',
            'password' => Hash::make('Admin1234*'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();

        $cliente = User::query()->firstOrNew(['email' => 'cliente@tienda.test']);
        $cliente->forceFill([
            'name' => 'Cliente Tienda',
            'password' => Hash::make('Cliente1234*'),
            'role' => 'user',
            'email_verified_at' => now(),
        ])->save();

        if (Prenda::count() === 0) {
            $chaqueta = Prenda::create([
                'nombre' => 'Chaqueta Cuero Clasica',
                'marca' => 'Zara',
                'tipo' => 'Chaqueta',
                'precio' => 320000,
            ]);
            $chaqueta->variantes()->createMany([
                ['talla' => 'M', 'color' => 'Negro', 'cantidad_disponible' => 12],
                ['talla' => 'L', 'color' => 'Café', 'cantidad_disponible' => 5],
            ]);

            $camiseta = Prenda::create([
                'nombre' => 'Camiseta Básica Algodón',
                'marca' => 'H&M',
                'tipo' => 'Camiseta',
                'precio' => 65000,
            ]);
            $camiseta->variantes()->createMany([
                ['talla' => 'S', 'color' => 'Blanco', 'cantidad_disponible' => 25],
                ['talla' => 'M', 'color' => 'Azul', 'cantidad_disponible' => 0],
            ]);

            $pantalon = Prenda::create([
                'nombre' => 'Jean Slim Fit',
                'marca' => 'Levi\'s',
                'tipo' => 'Pantalón',
                'precio' => 240000,
            ]);
            $pantalon->variantes()->createMany([
                ['talla' => '32', 'color' => 'Azul Oscuro', 'cantidad_disponible' => 8],
            ]);
        }
    }
}
