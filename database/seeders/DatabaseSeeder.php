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
        // 1. Create Users for the 7 Roles
        $commonPassword = Hash::make('admin');

        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Super Administrador',
                'password' => $commonPassword,
                'rol' => User::ROLE_SUPER_ADMIN,
                'activo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'gerente@gmail.com'],
            [
                'name' => 'Gerente Sucursal Senkata',
                'password' => $commonPassword,
                'rol' => User::ROLE_GERENTE,
                'activo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'bodega@gmail.com'],
            [
                'name' => 'Encargado de Almacén',
                'password' => $commonPassword,
                'rol' => User::ROLE_BODEGUERO,
                'activo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'vendedor@gmail.com'],
            [
                'name' => 'Vendedor de Mostrador',
                'password' => $commonPassword,
                'rol' => User::ROLE_VENDEDOR,
                'activo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'comprador@gmail.com'],
            [
                'name' => 'Responsable de Adquisiciones',
                'password' => $commonPassword,
                'rol' => User::ROLE_COMPRADOR,
                'activo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'auditor@gmail.com'],
            [
                'name' => 'Contador y Auditor',
                'password' => $commonPassword,
                'rol' => User::ROLE_AUDITOR,
                'activo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'despacho@gmail.com'],
            [
                'name' => 'Operador Logístico / Despacho',
                'password' => $commonPassword,
                'rol' => User::ROLE_DESPACHADOR,
                'activo' => true,
            ]
        );

        // 2. Create Categories
        $catElectronica = Categorias::firstOrCreate(['nombre' => 'Electrónica'], ['descripcion' => 'Dispositivos y gadgets']);
        $catHogar = Categorias::firstOrCreate(['nombre' => 'Hogar'], ['descripcion' => 'Artículos para el hogar']);
        $catHerramientas = Categorias::firstOrCreate(['nombre' => 'Herramientas'], ['descripcion' => 'Herramientas de construcción']);

        // 3. Create Almacenes (Sedes)
        $almSenkata = Almacenes::firstOrCreate(['nombre' => 'Sede Senkata'], ['ubicacion' => 'Av. 6 de Marzo, El Alto']);
        $almCeja = Almacenes::firstOrCreate(['nombre' => 'Sede La Ceja'], ['ubicacion' => 'Calle 2, El Alto']);

        // Asignar almacén al gerente y bodeguero
        User::where('email', 'gerente@gmail.com')->update(['almacen_id' => $almSenkata->id]);
        User::where('email', 'bodega@gmail.com')->update(['almacen_id' => $almSenkata->id]);

        // 4. Create Identidades
        $idCI = Identidades::firstOrCreate(['nombre' => 'CI']);
        $idNIT = Identidades::firstOrCreate(['nombre' => 'NIT']);

        // 5. Create Providers
        Proveedores::firstOrCreate(
            ['numero_documento' => '1020304050'],
            [
                'nombre' => 'Importadora Los Andes',
                'identidad_id' => $idNIT->id,
                'email' => 'ventas@losandes.com',
                'telefono' => '2284050',
                'direccion' => 'Zona Industrial, La Paz'
            ]
        );

        Proveedores::firstOrCreate(
            ['numero_documento' => '9988776655'],
            [
                'nombre' => 'Distribuidora El Sol',
                'identidad_id' => $idNIT->id,
                'email' => 'contacto@elsol.com',
                'telefono' => '70612345',
                'direccion' => 'Av. Montes, La Paz'
            ]
        );

        // 6. Create Products
        Productos::firstOrCreate(
            ['sku' => 'TOOL-001'],
            [
                'nombre' => 'Taladro Percutor Bosch',
                'descripcion' => 'Taladro profesional 600W',
                'codigo_barras' => '7770001',
                'precio' => 450.00,
                'categoria_id' => $catHerramientas->id
            ]
        );

        Productos::firstOrCreate(
            ['sku' => 'TOOL-002'],
            [
                'nombre' => 'Amoladora DeWalt',
                'descripcion' => 'Amoladora angular 4-1/2"',
                'codigo_barras' => '7770002',
                'precio' => 380.00,
                'categoria_id' => $catHerramientas->id
            ]
        );

        Productos::firstOrCreate(
            ['sku' => 'ELEC-001'],
            [
                'nombre' => 'Multímetro Digital',
                'descripcion' => 'Multímetro básico para hogar',
                'codigo_barras' => '7771001',
                'precio' => 85.00,
                'categoria_id' => $catElectronica->id
            ]
        );
    }
}
