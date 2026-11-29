<?php

use App\Models\Prenda;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function crearUsuarioConRol(string $email, string $role): User
{
    $user = new User([
        'name' => ucfirst($role) . ' Test',
        'email' => $email,
        'password' => Hash::make('Secret123*'),
    ]);
    $user->role = $role;
    $user->save();

    return $user;
}

test('requiere token en rutas protegidas y responde 401 en json', function () {
    $this->getJson('/api/v1/me')
        ->assertStatus(401)
        ->assertJsonStructure(['message']);
});

test('permite iniciar sesion, consultar me y revocar el token con logout', function () {
    $admin = crearUsuarioConRol('admin@prueba.test', 'admin');

    $loginResponse = $this->postJson('/api/v1/login', [
        'email' => $admin->email,
        'password' => 'Secret123*',
        'device_name' => 'Pest Test',
    ]);

    $loginResponse->assertStatus(200)
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.role', 'admin')
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

    $token = $loginResponse->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertStatus(200)
        ->assertJsonPath('data.email', $admin->email)
        ->assertJsonPath('data.role', 'admin');

    $this->withToken($token)
        ->postJson('/api/v1/logout')
        ->assertStatus(200);

    expect(PersonalAccessToken::count())->toBe(0);
});

test('login responde 422 con credenciales incorrectas y 429 al superar el limite de intentos', function () {
    crearUsuarioConRol('cliente@prueba.test', 'user');

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/login', [
            'email' => 'cliente@prueba.test',
            'password' => 'incorrecta',
            'device_name' => 'Pest',
        ])->assertStatus(422);
    }

    $this->postJson('/api/v1/login', [
        'email' => 'cliente@prueba.test',
        'password' => 'incorrecta',
        'device_name' => 'Pest',
    ])->assertStatus(429);
});

test('aplica policies de rol 403 para usuarios estandar y permite crud completo al admin', function () {
    $cliente = crearUsuarioConRol('cliente@prueba.test', 'user');
    $admin = crearUsuarioConRol('admin@prueba.test', 'admin');

    Sanctum::actingAs($cliente);

    $this->postJson('/api/v1/prendas', [
        'nombre' => 'Camisa Lino',
        'marca' => 'Zara',
        'tipo' => 'Camisa',
        'precio' => 120000,
    ])->assertStatus(403);

    Sanctum::actingAs($admin);

    $crearPrenda = $this->postJson('/api/v1/prendas', [
        'nombre' => 'Camisa Lino',
        'marca' => 'Zara',
        'tipo' => 'Camisa',
        'precio' => 120000,
    ])->assertStatus(201)
        ->assertJsonPath('data.nombre', 'Camisa Lino');

    $prendaId = $crearPrenda->json('data.id');

    $this->getJson('/api/v1/prendas/' . $prendaId)
        ->assertStatus(200)
        ->assertJsonPath('data.id', $prendaId);

    $this->putJson('/api/v1/prendas/' . $prendaId, [
        'precio' => 135000,
    ])->assertStatus(200)
        ->assertJsonPath('data.precio', 135000);

    $crearVariante = $this->postJson('/api/v1/variantes', [
        'prenda' => $prendaId,
        'talla' => 'M',
        'color' => 'Beige',
        'cantidad_disponible' => 10,
    ])->assertStatus(201)
        ->assertJsonPath('data.disponible', true);

    $varianteId = $crearVariante->json('data.id');

    $this->getJson('/api/v1/variantes/' . $varianteId . '/disponibilidad')
        ->assertStatus(200)
        ->assertJsonPath('data.disponible', true);

    $this->deleteJson('/api/v1/variantes/' . $varianteId)->assertStatus(200);
    $this->deleteJson('/api/v1/prendas/' . $prendaId)->assertStatus(200);
    $this->getJson('/api/v1/prendas/' . $prendaId)->assertStatus(404);
});

test('soporta filtros paginados, validacion 422 y resumen del dashboard', function () {
    $admin = crearUsuarioConRol('admin@prueba.test', 'admin');
    Sanctum::actingAs($admin);

    $p1 = Prenda::create(['nombre' => 'Chaqueta Cuero', 'marca' => 'Zara', 'tipo' => 'Chaqueta', 'precio' => 300000]);
    $p2 = Prenda::create(['nombre' => 'Camiseta Polo', 'marca' => 'Lacoste', 'tipo' => 'Camiseta', 'precio' => 150000]);

    Variante::create(['prenda' => $p1->id, 'talla' => 'M', 'color' => 'Negro', 'cantidad_disponible' => 4]);
    Variante::create(['prenda' => $p2->id, 'talla' => 'S', 'color' => 'Blanco', 'cantidad_disponible' => 0]);

    $this->postJson('/api/v1/prendas', ['nombre' => ''])->assertStatus(422);

    $this->getJson('/api/v1/prendas?marca=Zara&precio_min=200000&per_page=5')
        ->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.marca', 'Zara');

    $this->getJson('/api/v1/variantes?disponible=true')
        ->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.talla', 'M');

    $this->getJson('/api/v1/resumen')
        ->assertStatus(200)
        ->assertJsonPath('data.total_prendas', 2)
        ->assertJsonPath('data.total_variantes', 2)
        ->assertJsonPath('data.stock_total', 4)
        ->assertJsonPath('data.variantes_disponibles', 1)
        ->assertJsonPath('data.variantes_agotadas', 1);
});

test('integra apis publicas con cache y responde 503 controlado ante fallos sin cachear el error', function () {
    $cliente = crearUsuarioConRol('cliente@prueba.test', 'user');
    Sanctum::actingAs($cliente);
    Cache::flush();

    Http::fake([
        'https://api-colombia.com/*' => Http::sequence()
            ->push('Error', 500)
            ->push('Error', 500)
            ->push('Error', 500)
            ->push([['id' => 5, 'name' => 'Antioquia']], 200),
        'https://api.open-meteo.com/*' => Http::response([
            'latitude' => 6.1667,
            'longitude' => -75.5667,
            'current_weather' => [
                'temperature' => 22.5,
                'windspeed' => 7.2,
                'weathercode' => 1,
                'time' => '2026-11-29T15:00',
            ],
        ], 200),
    ]);

    $this->getJson('/api/v1/departamentos')->assertStatus(503);

    $this->getJson('/api/v1/departamentos')
        ->assertStatus(200)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Antioquia');

    $this->getJson('/api/v1/clima?latitud=6.1667&longitud=-75.5667')
        ->assertStatus(200)
        ->assertJsonPath('data.temperatura_c', 22.5);
});

test('la documentacion de scramble es accesible', function () {
    $this->get('/docs/api')->assertStatus(200);
});
