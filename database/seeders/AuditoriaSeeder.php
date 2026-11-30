<?php

namespace Database\Seeders;

use App\Models\Almacenes;
use App\Models\Productos;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AuditoriaSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->first();
        $gerente = User::where('email', 'gerente@gmail.com')->first();
        $vendedor = User::where('email', 'vendedor@gmail.com')->first();
        $bodega = User::where('email', 'bodega@gmail.com')->first();
        $auditor = User::where('email', 'auditor@gmail.com')->first();

        $almSenkata = Almacenes::where('nombre', 'like', '%Senkata%')->first();
        $almCeja = Almacenes::where('nombre', 'like', '%Ceja%')->first();

        $producto1 = Productos::first();
        $producto2 = Productos::skip(1)->first();

        $eventosPrueba = [
            // 1. Inicios de sesión (quién inició sesión y cuándo)
            [
                'almacen_id' => null,
                'user_id' => $admin ? $admin->id : 1,
                'tipo_evento' => 'login',
                'modulo_afectado' => 'autenticacion',
                'id_registro_afectado' => $admin ? $admin->id : 1,
                'valores_anteriores' => null,
                'valores_nuevos' => [
                    'evento' => 'Inicio de sesión exitoso',
                    'correo' => 'admin@gmail.com',
                    'nombre' => 'Super Administrador',
                    'rol' => 'Super Administrador',
                    'sede_asignada' => 'Vista Global Corporativa',
                ],
                'origen' => 'autenticacion_web',
                'direccion_ip' => '192.168.1.10',
                'agente_usuario' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0.0.0',
                'created_at' => Carbon::now()->subHours(8),
            ],
            [
                'almacen_id' => $almSenkata ? $almSenkata->id : 1,
                'user_id' => $gerente ? $gerente->id : 2,
                'tipo_evento' => 'login',
                'modulo_afectado' => 'autenticacion',
                'id_registro_afectado' => $gerente ? $gerente->id : 2,
                'valores_anteriores' => null,
                'valores_nuevos' => [
                    'evento' => 'Inicio de sesión exitoso',
                    'correo' => 'gerente@gmail.com',
                    'nombre' => 'Gerente Sucursal Senkata',
                    'rol' => 'Gerente de Sucursal',
                    'sede_asignada' => 'Sede Senkata',
                ],
                'origen' => 'autenticacion_web',
                'direccion_ip' => '192.168.1.15',
                'agente_usuario' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/125.0',
                'created_at' => Carbon::now()->subHours(6),
            ],
            [
                'almacen_id' => $almCeja ? $almCeja->id : 2,
                'user_id' => $vendedor ? $vendedor->id : 4,
                'tipo_evento' => 'login',
                'modulo_afectado' => 'autenticacion',
                'id_registro_afectado' => $vendedor ? $vendedor->id : 4,
                'valores_anteriores' => null,
                'valores_nuevos' => [
                    'evento' => 'Inicio de sesión exitoso',
                    'correo' => 'vendedor@gmail.com',
                    'nombre' => 'Vendedor de Mostrador',
                    'rol' => 'Vendedor / Caja',
                    'sede_asignada' => 'Sede La Ceja',
                ],
                'origen' => 'autenticacion_web',
                'direccion_ip' => '192.168.1.22',
                'agente_usuario' => 'Mozilla/5.0 (Linux; Android 14; SM-A546E) Mobile Chrome/124.0',
                'created_at' => Carbon::now()->subHours(4),
            ],
            [
                'almacen_id' => $almSenkata ? $almSenkata->id : 1,
                'user_id' => $bodega ? $bodega->id : 3,
                'tipo_evento' => 'login',
                'modulo_afectado' => 'autenticacion',
                'id_registro_afectado' => $bodega ? $bodega->id : 3,
                'valores_anteriores' => null,
                'valores_nuevos' => [
                    'evento' => 'Inicio de sesión exitoso',
                    'correo' => 'bodega@gmail.com',
                    'nombre' => 'Encargado de Almacén',
                    'rol' => 'Encargado de Almacén',
                    'sede_asignada' => 'Sede Senkata',
                ],
                'origen' => 'autenticacion_web',
                'direccion_ip' => '192.168.1.33',
                'agente_usuario' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0.0.0',
                'created_at' => Carbon::now()->subHours(2),
            ],

            // 2. Movimientos del sistema (Ventas, Compras, Ajustes, Precios)
            [
                'almacen_id' => $almSenkata ? $almSenkata->id : 1,
                'user_id' => $vendedor ? $vendedor->id : 4,
                'tipo_evento' => 'creacion',
                'modulo_afectado' => 'ventas',
                'id_registro_afectado' => 101,
                'valores_anteriores' => null,
                'valores_nuevos' => [
                    'comprobante' => 'TKT-SEN-00142',
                    'cliente' => 'Ferretería El Alto',
                    'total_bs' => 850.00,
                    'metodo_pago' => 'efectivo',
                    'items_despachados' => 2,
                ],
                'origen' => 'trigger_mysql',
                'direccion_ip' => '192.168.1.22',
                'agente_usuario' => 'Navegador POS Mostrador',
                'created_at' => Carbon::now()->subHours(3)->subMinutes(25),
            ],
            [
                'almacen_id' => $almSenkata ? $almSenkata->id : 1,
                'user_id' => $bodega ? $bodega->id : 3,
                'tipo_evento' => 'creacion',
                'modulo_afectado' => 'compras',
                'id_registro_afectado' => 45,
                'valores_anteriores' => null,
                'valores_nuevos' => [
                    'proveedor' => 'Importadora Los Andes',
                    'factura_nro' => 'FAC-78901',
                    'total_compra_bs' => 4500.00,
                    'articulos_recibidos' => 10,
                ],
                'origen' => 'trigger_mysql',
                'direccion_ip' => '192.168.1.33',
                'agente_usuario' => 'Terminal Recepción Almacén',
                'created_at' => Carbon::now()->subHours(2)->subMinutes(40),
            ],
            [
                'almacen_id' => null,
                'user_id' => $admin ? $admin->id : 1,
                'tipo_evento' => 'actualizacion',
                'modulo_afectado' => 'productos',
                'id_registro_afectado' => $producto1 ? $producto1->id : 1,
                'valores_anteriores' => [
                    'nombre' => 'Taladro Percutor Bosch',
                    'precio' => 430.00,
                    'sku' => 'TOOL-001',
                ],
                'valores_nuevos' => [
                    'nombre' => 'Taladro Percutor Bosch',
                    'precio' => 450.00,
                    'sku' => 'TOOL-001',
                ],
                'origen' => 'trigger_mysql',
                'direccion_ip' => '192.168.1.10',
                'agente_usuario' => 'Panel Administración',
                'created_at' => Carbon::now()->subHours(1)->subMinutes(50),
            ],
            [
                'almacen_id' => null,
                'user_id' => $admin ? $admin->id : 1,
                'tipo_evento' => 'actualizacion',
                'modulo_afectado' => 'parametros',
                'id_registro_afectado' => 1,
                'valores_anteriores' => [
                    'clave' => 'pos.permitir_negativos',
                    'valor' => 'true',
                ],
                'valores_nuevos' => [
                    'clave' => 'pos.permitir_negativos',
                    'valor' => 'false',
                ],
                'origen' => 'trigger_mysql',
                'direccion_ip' => '192.168.1.10',
                'agente_usuario' => 'Panel Administración',
                'created_at' => Carbon::now()->subHours(1)->subMinutes(15),
            ],
            [
                'almacen_id' => $almCeja ? $almCeja->id : 2,
                'user_id' => $gerente ? $gerente->id : 2,
                'tipo_evento' => 'ajuste_inventario',
                'modulo_afectado' => 'inventarios',
                'id_registro_afectado' => 88,
                'valores_anteriores' => [
                    'producto' => 'Amoladora DeWalt',
                    'stock_sistema' => 20,
                ],
                'valores_nuevos' => [
                    'producto' => 'Amoladora DeWalt',
                    'stock_verificado' => 22,
                    'tipo_ajuste' => 'sobrante_arqueo',
                ],
                'origen' => 'aplicacion',
                'direccion_ip' => '192.168.1.15',
                'agente_usuario' => 'Módulo Arqueo Físico Móvil',
                'created_at' => Carbon::now()->subMinutes(35),
            ],
        ];

        foreach ($eventosPrueba as $evento) {
            RegistroAuditoria::create($evento);
        }
    }
}
