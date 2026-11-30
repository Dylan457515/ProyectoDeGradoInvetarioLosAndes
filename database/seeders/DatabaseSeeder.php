<?php

namespace Database\Seeders;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Identidades;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mostrador = Almacenes::firstOrCreate(
            ['nombre' => 'La Ceja / Mostrador'], ['ubicacion' => 'Zona La Ceja, El Alto']
        );
        Almacenes::firstOrCreate(['nombre' => 'La Ceja / Depósito'], ['ubicacion' => 'Zona La Ceja, El Alto']);

        foreach ([
            'admin' => ['Administración Demo', User::ROLE_SUPER_ADMIN],
            'gerencia' => ['Gerencia Demo', User::ROLE_GERENTE],
            'ventas' => ['Mostrador Demo', User::ROLE_VENDEDOR],
            'compras' => ['Compras Demo', User::ROLE_COMPRADOR],
            'almacen' => ['Almacén Demo', User::ROLE_BODEGUERO],
            'auditor' => ['Auditoría Demo', User::ROLE_AUDITOR],
        ] as $usuario => [$nombre, $rol]) {
            $cuenta = User::firstOrNew(['email' => "$usuario@gmail.com"], [
                'name' => $nombre,
                'password' => config('control.demo_password') ?: 'ControlDemo2026!',
                'rol' => $rol,
                'activo' => true,
                'almacen_id' => $rol === User::ROLE_VENDEDOR ? $mostrador->id : null,
            ]);
            if (!$cuenta->exists) {
                $cuenta->forceFill(['demo_acceso' => true])->save();
            }
        }

        $ci = Identidades::firstOrCreate(['nombre' => 'CI']);
        $nit = Identidades::firstOrCreate(['nombre' => 'NIT']);
        foreach (['001' => 'Cliente de mostrador', '002' => 'Librería de práctica', '003' => 'Oficina de demostración'] as $codigo => $nombre) {
            Clientes::firstOrCreate(['numero_documento' => "SIM-C-$codigo"], [
                'nombre' => $nombre, 'identidad_id' => $ci->id,
            ]);
        }
        foreach (['001' => 'Mayorista Papel Ficticio', '002' => 'Distribuidora Insumos Demo'] as $codigo => $nombre) {
            Proveedores::firstOrCreate(['numero_documento' => "SIM-P-$codigo"], [
                'nombre' => $nombre, 'identidad_id' => $nit->id, 'email' => "proveedor$codigo@control.example",
            ]);
        }

        $categorias = [
            'Papelería escolar' => [
                'Cuadernos' => [['Cuaderno cuadriculado A4', 14, 32], ['Cuaderno rayado 100 hojas', 12, 30]],
                'Escritura' => [['Lápiz grafito HB', 2.5, 20], ['Bolígrafo azul', 3.5, 180], ['Marcador escolar', 7, 18]],
            ],
            'Oficina' => [
                'Papeles' => [['Resma papel bond A4', 43, 16], ['Papel de colores A4', 19, 9]],
                'Organización' => [['Archivador tamaño oficio', 26, 6], ['Carpeta plástica A4', 5, 22]],
            ],
            'Accesorios' => [
                'Informática' => [['Memoria USB 32 GB', 48, 9], ['Cable USB-C', 27, 10], ['Mouse óptico', 38, 7]],
            ],
        ];
        $indice = 1;
        foreach ($categorias as $nombrePadre => $grupos) {
            $padre = Categorias::firstOrCreate(['nombre' => $nombrePadre]);
            foreach ($grupos as $nombreGrupo => $articulos) {
                $grupo = Categorias::firstOrCreate(['nombre' => $nombreGrupo], ['categoria_padre_id' => $padre->id]);
                foreach ($articulos as [$nombre, $precio, $minimo]) {
                    Productos::firstOrCreate(['sku' => sprintf('SIM-%03d', $indice++)], [
                        'nombre' => $nombre, 'precio' => $precio, 'categoria_id' => $grupo->id, 'stock_minimo' => $minimo,
                    ]);
                }
            }
        }

        $this->call([ConfiguracionInicialSeeder::class, MovimientosHistoricosSeeder::class]);
    }
}
