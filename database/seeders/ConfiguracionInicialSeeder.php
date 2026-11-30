<?php

namespace Database\Seeders;

use App\Models\ConfiguracionesSistema;
use App\Models\FactoresEstacionales;
use App\Models\Notificaciones;
use App\Models\Almacenes;
use App\Models\Productos;
use Illuminate\Database\Seeder;

class ConfiguracionInicialSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Configuraciones del Sistema Zero-Code
        $configs = [
            [
                'clave' => 'pos.permitir_negativos',
                'valor' => 'false',
                'tipo_dato' => 'booleano',
                'grupo' => 'pos',
                'descripcion' => 'Bloquea cualquier venta que supere el saldo real en bodega',
            ],
            [
                'clave' => 'inventario.dias_reposicion_lead_time',
                'valor' => '3',
                'tipo_dato' => 'numero',
                'grupo' => 'inventario',
                'descripcion' => 'Tiempo promedio de entrega del distribuidor mayorista en días',
            ],
            [
                'clave' => 'notificaciones.chat_id_telegram',
                'valor' => '@control_alertas_losandes',
                'tipo_dato' => 'texto',
                'grupo' => 'alertas',
                'descripcion' => 'Canal de alertas urgentes para la gerencia',
            ],
            [
                'clave' => 'impresion.pie_ticket',
                'valor' => 'Comercial Los Andes - Casa Matriz La Ceja / Sucursal Senkata - El Alto, Bolivia',
                'tipo_dato' => 'texto',
                'grupo' => 'general',
                'descripcion' => 'Datos tributarios y comerciales al pie del ticket térmico',
            ],
        ];

        foreach ($configs as $cfg) {
            ConfiguracionesSistema::firstOrCreate(
                ['clave' => $cfg['clave'], 'almacen_id' => null],
                $cfg
            );
        }

        // 2. Factores Estacionales de El Alto
        $factores = [
            [
                'nombre_evento' => 'Inicio de Gestión Escolar',
                'tipo_factor' => 'rango_meses',
                'mes_inicio' => 1,
                'mes_fin' => 3,
                'multiplicador_demanda' => 2.40,
                'descripcion' => 'Pico de demanda por útiles escolares y papelería (fines de enero a marzo)',
                'estado' => 'activo',
            ],
            [
                'nombre_evento' => 'Feria 16 de Julio (Jueves y Domingo)',
                'tipo_factor' => 'dia_semana',
                'dias_semana' => [4, 7],
                'multiplicador_demanda' => 1.40,
                'descripcion' => 'Incremento comercial en ferias tradicionales de El Alto',
                'estado' => 'activo',
            ],
            [
                'nombre_evento' => 'Alasita',
                'tipo_factor' => 'rango_fechas',
                'fecha_inicio' => '01-24',
                'fecha_fin' => '02-07',
                'multiplicador_demanda' => 1.60,
                'descripcion' => 'Feria tradicional de Alasita',
                'estado' => 'activo',
            ],
            [
                'nombre_evento' => 'Navidad y Fin de Año',
                'tipo_factor' => 'rango_meses',
                'mes_inicio' => 12,
                'mes_fin' => 12,
                'multiplicador_demanda' => 1.80,
                'descripcion' => 'Campañas comerciales de diciembre',
                'estado' => 'activo',
            ],
        ];

        foreach ($factores as $factor) {
            FactoresEstacionales::firstOrCreate(
                ['nombre_evento' => $factor['nombre_evento']],
                $factor
            );
        }

        // 3. Notificación Inicial de Bienvenida / Alerta de Sistema
        $almacen = Almacenes::first();
        if ($almacen) {
            Notificaciones::firstOrCreate(
                ['titulo' => 'Sistema Inicializado Operativo'],
                [
                    'almacen_id' => $almacen->id,
                    'tipo_alerta' => 'stock_minimo',
                    'mensaje' => 'Bienvenido al Sistema de Control e Inventario de Comercial Los Andes.',
                    'nivel_criticidad' => 'informativo',
                    'leido' => false,
                ]
            );
        }
    }
}
