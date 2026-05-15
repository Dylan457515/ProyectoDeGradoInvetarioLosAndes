<?php

namespace Database\Seeders;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Identidades;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Admin User
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('admin'),
        ]);

        // 2. Create Categories
        $catElectronica = Categorias::create(['nombre' => 'Electrónica', 'descripcion' => 'Dispositivos y gadgets']);
        $catHogar = Categorias::create(['nombre' => 'Hogar', 'descripcion' => 'Artículos para el hogar']);
        $catHerramientas = Categorias::create(['nombre' => 'Herramientas', 'descripcion' => 'Herramientas de construcción']);

        // 3. Create Almacenes (Sedes)
        $almSenkata = Almacenes::create(['nombre' => 'Sede Senkata', 'ubicacion' => 'Av. 6 de Marzo, El Alto']);
        $almCeja = Almacenes::create(['nombre' => 'Sede La Ceja', 'ubicacion' => 'Calle 2, El Alto']);

        // 4. Create Identidades
        $idCI = Identidades::create(['nombre' => 'CI']);
        $idNIT = Identidades::create(['nombre' => 'NIT']);

        // 5. Create Providers
        Proveedores::create([
            'nombre' => 'Importadora Los Andes',
            'identidad_id' => $idNIT->id,
            'numero_documento' => '1020304050',
            'email' => 'ventas@losandes.com',
            'telefono' => '2284050',
            'direccion' => 'Zona Industrial, La Paz'
        ]);

        Proveedores::create([
            'nombre' => 'Distribuidora El Sol',
            'identidad_id' => $idNIT->id,
            'numero_documento' => '9988776655',
            'email' => 'contacto@elsol.com',
            'telefono' => '70612345',
            'direccion' => 'Av. Montes, La Paz'
        ]);

        // 6. Create Products
        Productos::create([
            'nombre' => 'Taladro Percutor Bosch',
            'descripcion' => 'Taladro profesional 600W',
            'sku' => 'TOOL-001',
            'codigo_barras' => '7770001',
            'precio' => 450.00,
            'categoria_id' => $catHerramientas->id
        ]);

        Productos::create([
            'nombre' => 'Amoladora DeWalt',
            'descripcion' => 'Amoladora angular 4-1/2"',
            'sku' => 'TOOL-002',
            'codigo_barras' => '7770002',
            'precio' => 380.00,
            'categoria_id' => $catHerramientas->id
        ]);

        Productos::create([
            'nombre' => 'Multímetro Digital',
            'descripcion' => 'Multímetro básico para hogar',
            'sku' => 'ELEC-001',
            'codigo_barras' => '7771001',
            'precio' => 85.00,
            'categoria_id' => $catElectronica->id
        ]);
    }
}
