<?php

namespace Database\Seeders;

use App\Models\Almacenes;
use App\Models\Clientes;
use App\Models\Compras;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\Ventas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MovimientosHistoricosSeeder extends Seeder
{
    public function run(): void
    {
        $depositos = Almacenes::where('nombre', 'like', 'La Ceja / %')->orderBy('id')->get();
        $productos = Productos::where('sku', 'like', 'SIM-%')->orderBy('sku')->get();
        $proveedores = Proveedores::where('numero_documento', 'like', 'SIM-P-%')->orderBy('id')->pluck('id');
        $clientes = Clientes::where('numero_documento', 'like', 'SIM-C-%')->orderBy('id')->pluck('id');
        $esteMes = CarbonImmutable::now()->startOfMonth();
        $correlativo = 1;

        foreach ($depositos as $deposito) {
            foreach ($productos as $indice => $producto) {
                $saldo = 0;
                $valor = 0.0;
                for ($i = 12; $i >= 0; $i--) {
                    $mes = $esteMes->subMonths($i);
                    $estacional = in_array($mes->month, [1, 2, 3, 12], true) ? 1.4 : 1;
                    $demanda = (int) round((4 + ($indice * 3 + $mes->month) % 12) * $estacional);
                    $unidades = $demanda * 3 + ($i % 3) - 1 + ($i === 12 ? min(35, $producto->stock_minimo) : 0);
                    $costo = round($producto->precio * (0.58 + ($mes->month % 4) * 0.02), 2);
                    $fecha = $mes->setTime(9, 0);
                    $saldo += $unidades;
                    $valor += $unidades * $costo;
                    $this->movimiento($producto->id, $deposito->id, $correlativo++, $fecha, $unidades, $costo,
                        $saldo, $valor, Compras::class, $proveedores[$indice % $proveedores->count()]);

                    foreach ([5, 14, 24] as $turno => $dia) {
                        $fecha = $mes->addDays($dia - 1)->setTime(11, 0);
                        if ($fecha->isFuture()) {
                            continue;
                        }
                        $promedio = round($valor / $saldo, 4);
                        $saldo -= $demanda;
                        $valor -= round($demanda * $promedio, 2);
                        $this->movimiento($producto->id, $deposito->id, $correlativo++, $fecha, $demanda,
                            (float) $producto->precio, $saldo, $valor, Ventas::class, $clientes[$turno], $promedio);
                    }
                }
            }
        }
    }

    private function movimiento(
        int $producto, int $deposito, int $correlativo, CarbonImmutable $fecha, int $cantidad,
        float $precio, int $saldo, float $valor, string $tipo, int $tercero, ?float $costoSalida = null
    ): void {
        $entrada = $tipo === Compras::class;
        $tabla = $entrada ? 'compras' : 'ventas';
        $terceroCampo = $entrada ? 'proveedor_id' : 'cliente_id';
        $total = round($cantidad * $precio, 2);
        $marcaTiempo = ['created_at' => $fecha, 'updated_at' => $fecha];
        $id = DB::table($tabla)->insertGetId([
            ...$marcaTiempo,
            'tipo_comprobante' => 2,
            'serie' => $entrada ? 'SIM-C' : 'SIM-V',
            'correlativo' => $correlativo,
            'fecha' => $fecha,
            'almacen_id' => $deposito,
            $terceroCampo => $tercero,
            'total' => $total,
            'observacion' => 'Datos ficticios de demostración',
        ]);
        DB::table('detalles_productos')->insert([
            ...$marcaTiempo,
            'producto_id' => $producto,
            'detalles_type' => $tipo,
            'detalles_id' => $id,
            'cantidad' => $cantidad,
            'precio' => $precio,
            'subtotal' => $total,
        ]);
        $direccion = $entrada ? 'entrada' : 'salida';
        $costo = $costoSalida ?? $precio;
        DB::table('inventarios')->insert([
            ...$marcaTiempo,
            'detalle' => 'Demostración · '.$tabla,
            "cantidad_{$direccion}" => $cantidad,
            "costo_{$direccion}" => $costo,
            "total_{$direccion}" => round($cantidad * $costo, 2),
            'cantidad_balance' => $saldo,
            'costo_balance' => $saldo > 0 ? round($valor / $saldo, 4) : $costo,
            'total_balance' => round($valor, 2),
            'producto_id' => $producto,
            'almacen_id' => $deposito,
            'inventariable_id' => $id,
            'inventariable_type' => $tipo,
        ]);
    }
}
