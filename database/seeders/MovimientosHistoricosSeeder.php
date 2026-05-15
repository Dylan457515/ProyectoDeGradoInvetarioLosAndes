<?php

namespace Database\Seeders;

use App\Models\Almacenes;
use App\Models\Compras;
use App\Models\DetallesProducto;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\Ventas;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MovimientosHistoricosSeeder extends Seeder
{
    public function run(): void
    {
        $productos = Productos::all();
        $almacenes = Almacenes::all();
        $proveedor = Proveedores::first();
        
        if (!$proveedor) return;

        // 1. Create dummy data for FK constraints (using updateOrInsert to avoid duplicates)
        $cliente = DB::table('clientes')->where('numero_documento', '000000')->first();
        if (!$cliente) {
            $clienteId = DB::table('clientes')->insertGetId([
                'nombre' => 'Cliente General',
                'numero_documento' => '000000',
                'identidad_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $clienteId = $cliente->id;
        }

        $orden = DB::table('ordenes_compras')->where('serie', 'ORD-GEN')->first();
        if (!$orden) {
            $ordenId = DB::table('ordenes_compras')->insertGetId([
                'tipo_comprobante' => 1,
                'serie' => 'ORD-GEN',
                'correlativo' => 1,
                'fecha' => now(),
                'proveedor_id' => $proveedor->id,
                'total' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $ordenId = $orden->id;
        }

        $cotizacion = DB::table('cotizaciones')->where('serie', 'COT-GEN')->first();
        if (!$cotizacion) {
            $cotizacionId = DB::table('cotizaciones')->insertGetId([
                'tipo_comprobante' => 1,
                'serie' => 'COT-GEN',
                'correlativo' => 1,
                'fecha' => now(),
                'total' => 0,
                'cliente_id' => $clienteId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $cotizacionId = $cotizacion->id;
        }

        $now = Carbon::now();

        foreach ($productos as $producto) {
            // Check if history already exists for this product to avoid duplicates
            if (Inventarios::where('producto_id', $producto->id)->where('detalle', 'LIKE', '%Histórica%')->exists()) {
                continue;
            }

            $stockActual = 0;

            // Generate 12 months of history
            for ($i = 12; $i >= 0; $i--) {
                $fechaMes = (clone $now)->subMonths($i)->startOfMonth();
                $diasEnMes = $fechaMes->daysInMonth;

                // Purchase Logic
                $cantidadCompra = rand(50, 100);
                $precioCompra = $producto->precio * 0.7;
                
                $compra = Compras::create([
                    'tipo_comprobante' => 1,
                    'serie' => 'F-HIST',
                    'correlativo' => 1000 + ($producto->id * 100) + $i,
                    'fecha' => (clone $fechaMes)->addDays(rand(1, 5)),
                    'proveedor_id' => $proveedor->id,
                    'almacen_id' => $almacenes->first()->id,
                    'total' => $cantidadCompra * $precioCompra,
                    'orden_compra_id' => $ordenId,
                    'created_at' => (clone $fechaMes)->addDays(1),
                ]);

                DetallesProducto::create([
                    'producto_id' => $producto->id,
                    'detalles_type' => Compras::class,
                    'detalles_id' => $compra->id,
                    'cantidad' => $cantidadCompra,
                    'precio' => $precioCompra,
                    'subtotal' => $cantidadCompra * $precioCompra,
                ]);

                $stockActual += $cantidadCompra;
                
                Inventarios::create([
                    'detalle' => "Compra Histórica - Mes $i",
                    'cantidad_entrada' => $cantidadCompra,
                    'costo_entrada' => $precioCompra,
                    'total_entrada' => $cantidadCompra * $precioCompra,
                    'cantidad_balance' => $stockActual,
                    'costo_balance' => $precioCompra,
                    'total_balance' => $stockActual * $precioCompra,
                    'producto_id' => $producto->id,
                    'almacen_id' => $almacenes->first()->id,
                    'inventariable_id' => $compra->id,
                    'inventariable_type' => Compras::class,
                    'created_at' => $compra->fecha,
                ]);

                // Seasonal Demand Logic (Patterns for AI)
                $multiplicadorEstacional = 1.0;
                if ($i % 3 == 0) $multiplicadorEstacional = 1.5; 

                $ventasMes = rand(30, 45) * $multiplicadorEstacional;
                
                for ($j = 0; $j < 5; $j++) {
                    $cantVenta = ceil($ventasMes / 5);
                    if ($stockActual < $cantVenta) continue;

                    $fechaVenta = (clone $fechaMes)->addDays(rand(6, $diasEnMes - 1));

                    $ventaId = DB::table('ventas')->insertGetId([
                        'tipo_comprobante' => 1,
                        'serie' => 'V-HIST',
                        'correlativo' => 2000 + ($producto->id * 1000) + ($i * 10) + $j,
                        'fecha' => $fechaVenta,
                        'cliente_id' => $clienteId,
                        'almacen_id' => $almacenes->first()->id,
                        'total' => $cantVenta * $producto->precio,
                        'cotizaciones_id' => $cotizacionId,
                        'created_at' => $fechaVenta,
                        'updated_at' => $fechaVenta,
                    ]);

                    DetallesProducto::create([
                        'producto_id' => $producto->id,
                        'detalles_type' => Ventas::class,
                        'detalles_id' => $ventaId,
                        'cantidad' => $cantVenta,
                        'precio' => $producto->precio,
                        'subtotal' => $cantVenta * $producto->precio,
                    ]);

                    $stockActual -= $cantVenta;

                    Inventarios::create([
                        'detalle' => "Venta Histórica - Mes $i",
                        'cantidad_salida' => $cantVenta,
                        'costo_salida' => $producto->precio,
                        'total_salida' => $cantVenta * $producto->precio,
                        'cantidad_balance' => $stockActual,
                        'costo_balance' => $precioCompra,
                        'total_balance' => $stockActual * $precioCompra,
                        'producto_id' => $producto->id,
                        'almacen_id' => $almacenes->first()->id,
                        'inventariable_id' => $ventaId,
                        'inventariable_type' => Ventas::class,
                        'created_at' => $fechaVenta,
                    ]);
                }
            }
        }
    }
}
