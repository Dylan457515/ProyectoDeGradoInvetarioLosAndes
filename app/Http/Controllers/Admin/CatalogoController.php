<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\ConteoInventario;
use App\Models\Identidades;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\TurnosCaja;
use App\Models\User;
use App\Services\Kardex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogoController extends Controller
{
    private const MODELOS = [
        'almacenes' => Almacenes::class,
        'categorias' => Categorias::class,
        'clientes' => Clientes::class,
        'identidades' => Identidades::class,
        'productos' => Productos::class,
        'proveedores' => Proveedores::class,
    ];

    public function cambiarArchivo(Request $request, string $catalogo, int $id, Kardex $kardex)
    {
        $modelo = self::MODELOS[$catalogo] ?? abort(404);
        $request->validate(['archivado' => 'required|boolean']);
        $archivar = $request->boolean('archivado');

        $motivo = DB::transaction(function () use ($modelo, $id, $archivar, $kardex) {
            $registro = $modelo::lockForUpdate()->findOrFail($id);
            if ($archivar === ($registro->archivado_en !== null)) {
                return null;
            }

            $motivo = $archivar ? $this->impedimentoArchivo($registro, $kardex) : $this->impedimentoReactivacion($registro);
            if ($motivo === null) {
                $registro->archivado_en = $archivar ? now() : null;
                $registro->save();
            }

            return $motivo;
        }, 3);

        return redirect()->route("admin.{$catalogo}.index")->with('swal', [
            'icon' => $motivo ? 'error' : 'success',
            'title' => $motivo ? 'No se pudo cambiar el estado' : ($archivar ? 'Registro archivado' : 'Registro reactivado'),
            'text' => $motivo ?? ($archivar ? 'Se conserva en el historial.' : 'Ya está disponible en operaciones nuevas.'),
        ]);
    }

    private function impedimentoArchivo(Model $registro, Kardex $kardex): ?string
    {
        $id = $registro->getKey();
        $ordenes = OrdenesCompra::whereIn('estado', ['emitida', 'parcial']);
        $conteos = ConteoInventario::where('estado', 'pendiente');

        return match (true) {
            $registro instanceof Productos => match (true) {
                $kardex->existencias(incluirArchivados: true)->where('productos.id', $id)->where('inventarios.cantidad_balance', '>', 0)->exists()
                    => 'El producto tiene existencias. Registra su salida antes de archivarlo.',
                $ordenes->join('orden_compra_lineas', 'orden_id', '=', 'ordenes_compras.id')->where('producto_id', $id)->exists(),
                $conteos->join('conteo_inventario_lineas', 'conteo_id', '=', 'conteos_inventario.id')->where('producto_id', $id)->exists()
                    => 'El producto tiene una orden o un conteo pendiente.',
                default => null,
            },
            $registro instanceof Almacenes => match (true) {
                $kardex->existencias($id, incluirArchivados: true)->where('inventarios.cantidad_balance', '>', 0)->exists()
                    => 'El almacén tiene existencias. Trasládalas antes de archivarlo.',
                User::where('almacen_id', $id)->where('activo', true)->exists()
                    => 'Reasigna a los usuarios activos del almacén antes de archivarlo.',
                $ordenes->where('almacen_id', $id)->exists(),
                $conteos->where('almacen_id', $id)->exists(),
                TurnosCaja::where('almacen_id', $id)->where('estado', 'abierto')->exists()
                    => 'El almacén tiene una orden, un conteo o un turno de caja pendiente.',
                DB::table('reservas_zona')->join('zonas_almacen', 'zonas_almacen.id', '=', 'reservas_zona.zona_id')
                    ->where('almacen_id', $id)->whereNull('liberada_en')->exists()
                    => 'Libera las reservas de espacio antes de archivar el almacén.',
                default => null,
            },
            $registro instanceof Categorias && ($registro->hijas()->activos()->exists() || $registro->productos()->activos()->exists())
                => 'Archiva o reasigna los productos y subcategorías activos primero.',
            $registro instanceof Identidades && (Clientes::activos()->where('identidad_id', $id)->exists()
                || Proveedores::activos()->where('identidad_id', $id)->exists())
                => 'El tipo de documento se usa en clientes o proveedores activos.',
            $registro instanceof Proveedores && $ordenes->where('proveedor_id', $id)->exists()
                => 'El proveedor tiene una orden de compra pendiente.',
            default => null,
        };
    }

    private function impedimentoReactivacion(Model $registro): ?string
    {
        return match (true) {
            $registro instanceof Productos && $registro->Categorias?->archivado_en !== null
                => 'Reactiva la categoría del producto primero.',
            $registro instanceof Categorias && $registro->padre?->archivado_en !== null
                => 'Reactiva la categoría superior primero.',
            ($registro instanceof Clientes || $registro instanceof Proveedores)
                && Identidades::whereKey($registro->identidad_id)->whereNotNull('archivado_en')->exists()
                => 'Reactiva el tipo de documento primero.',
            default => null,
        };
    }
}
