<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use App\Models\Productos;
use App\Services\EspacioAlmacen;
use App\Services\Kardex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EspacioAlmacenController
{
    public function index(Request $request, EspacioAlmacen $espacio, Kardex $kardex)
    {
        $limite = $request->user()->limiteAlmacen();
        $sedes = Almacenes::activos()->when($limite, fn ($q) => $q->whereKey($limite))->orderBy('nombre')->get();
        $id = $request->integer('sede') ?: ($request->session()->get('sucursal_activa_id') ?? $sedes->first()?->id);
        $sede = $id ? $sedes->find($id) ?? abort(404) : null;
        if (!$sede) {
            return view('admin.almacenes.espacio', compact('sedes', 'sede'));
        }

        $zonas = DB::table('zonas_almacen')->where('almacen_id', $id)->orderBy('nombre')->get()
            ->map(fn ($zona) => (object) ((array) $zona + $espacio->ocupacion($zona->id)));
        $lotes = DB::table('lotes_almacen as l')->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->leftJoin('zonas_almacen as z', 'z.id', '=', 'l.zona_id')
            ->where('l.almacen_id', $id)->where('l.cantidad', '>', 0);
        $filtros = $request->validate(['buscar' => 'nullable|string|max:100', 'lote' => 'nullable|integer|min:1']);
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $loteElegido = isset($filtros['lote']) ? (int) $filtros['lote'] : null;
        $lotesLista = (clone $lotes)->when($buscar, fn ($consulta) => $consulta->where(fn ($q) =>
            $q->where('p.nombre', 'like', "%{$buscar}%")->orWhere('l.codigo', 'like', "%{$buscar}%")))
            ->when($loteElegido, fn ($consulta) => $consulta->where('l.id', $loteElegido))
            ->orderBy('l.id', 'desc')->paginate(20, ['l.*', 'p.nombre as producto', 'z.nombre as zona'])->withQueryString();
        $asignados = (clone $lotes)->groupBy('l.producto_id')->selectRaw('l.producto_id, SUM(l.cantidad) AS unidades')
            ->pluck('unidades', 'producto_id');
        $saldos = $kardex->existencias($id)->orderBy('productos.nombre')->get();
        $sinUbicar = $saldos->map(function ($saldo) use ($asignados) {
            $saldo->pendiente = max(0, $saldo->cantidad - ($asignados[$saldo->producto_id] ?? 0));

            return $saldo;
        })->where('pendiente', '>', 0);
        $reglas = DB::table('reglas_almacen')->where('almacen_id', $id)->get()->keyBy('producto_id');
        $productos = Productos::activos()->orderBy('nombre')->get(['id', 'nombre']);
        $reservas = DB::table('reservas_zona')->whereIn('zona_id', $zonas->pluck('id'))->whereNull('liberada_en')
            ->orderBy('id')->get()->groupBy('zona_id');
        $porVencer = (clone $lotes)->whereBetween('l.vence', [today()->toDateString(), today()->addDays(30)->toDateString()])->count();
        $enRecepcion = (clone $lotes)->whereNull('l.zona_id')->sum('l.cantidad');
        $historial = DB::table('historial_lotes as h')->join('lotes_almacen as l', 'l.id', '=', 'h.lote_id')
            ->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->leftJoin('zonas_almacen as z', 'z.id', '=', 'h.zona_id')
            ->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->where('l.almacen_id', $id)->latest('h.id')
            ->paginate(12, ['h.*', 'p.nombre as producto', 'l.codigo', 'z.nombre as zona', 'u.name as usuario'], 'historial')
            ->withQueryString()->fragment('historial');

        return view('admin.almacenes.espacio', compact('sedes', 'sede', 'zonas', 'lotesLista', 'sinUbicar',
            'reglas', 'productos', 'reservas', 'porVencer', 'enRecepcion', 'historial', 'buscar', 'loteElegido', 'saldos'));
    }

    public function zona(Request $request, EspacioAlmacen $espacio, Almacenes $almacen)
    {
        $this->autorizar($request, $almacen);
        $datos = $request->validate([
            'zona_id' => 'nullable|integer',
            'nombre' => ['required', 'string', 'max:80', Rule::unique('zonas_almacen')->where('almacen_id', $almacen->id)
                ->ignore($request->integer('zona_id'))],
            'tipo' => 'required|string|max:80',
            'capacidad' => 'required|integer|min:1|max:1000000',
            'en_servicio' => 'required|boolean',
        ]);
        DB::transaction(function () use ($datos, $almacen, $espacio) {
            Almacenes::bloquearActivos([$almacen->id], 'items');
            $id = $datos['zona_id'] ?? null;
            unset($datos['zona_id']);
            if ($id) {
                $zona = $this->zonaBloqueada($almacen, $id);
                if (array_sum($espacio->ocupacion($zona->id, true)) > $datos['capacidad']) {
                    $espacio->rechazar('La nueva capacidad es menor al espacio ocupado y reservado.');
                }
                DB::table('zonas_almacen')->where('id', $id)->update($datos + ['updated_at' => now()]);
            } else {
                DB::table('zonas_almacen')->insert($datos + ['almacen_id' => $almacen->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        }, 3);

        return $this->volver($almacen, 'Zona guardada.');
    }

    public function regla(Request $request, Almacenes $almacen)
    {
        $this->autorizar($request, $almacen);
        $datos = $request->validate([
            'producto_id' => 'required|integer|exists:productos,id,archivado_en,NULL',
            'rotacion' => ['required', Rule::in(array_keys(EspacioAlmacen::REGLAS))],
            'minimo' => 'nullable|integer|min:0|max:2147483647',
            'maximo' => ['nullable', 'integer', 'min:1', 'max:2147483647',
                Rule::when($request->filled('minimo'), 'gte:minimo')],
            'habilitado' => 'required|boolean',
        ]);
        DB::transaction(function () use ($datos, $almacen) {
            Almacenes::bloquearActivos([$almacen->id], 'items');
            Productos::bloquearActivos([$datos['producto_id']], 'producto_id');
            $producto = $datos['producto_id'];
            unset($datos['producto_id']);
            DB::table('reglas_almacen')->updateOrInsert(['almacen_id' => $almacen->id, 'producto_id' => $producto],
                $datos + ['minimo' => null, 'maximo' => null]);
        }, 3);

        return $this->volver($almacen, 'Regla del producto guardada.');
    }

    public function ubicar(Request $request, Almacenes $almacen, EspacioAlmacen $espacio, Kardex $kardex)
    {
        $this->autorizar($request, $almacen);
        $datos = $request->validate([
            'lote_id' => 'nullable|integer',
            'producto_id' => 'required|integer|exists:productos,id,archivado_en,NULL',
            'zona_id' => 'required|integer',
            'codigo' => 'nullable|string|max:60',
            'ingreso' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'vence' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('ingreso'), 'after_or_equal:ingreso')],
            'cantidad' => 'required|integer|min:1|max:2147483647',
            'unidades_por_posicion' => 'required|integer|min:1|max:2147483647',
            'motivo' => 'required_with:lote_id|nullable|string|max:180',
            'revisado' => 'nullable|boolean',
            'reserva_id' => 'nullable|integer',
        ]);
        DB::transaction(function () use ($datos, $almacen, $espacio, $kardex) {
            Almacenes::bloquearActivos([$almacen->id], 'items');
            Productos::bloquearActivos([$datos['producto_id']], 'producto_id');
            $zona = $this->zonaBloqueada($almacen, $datos['zona_id']);
            if (!$zona->en_servicio) {
                $espacio->rechazar('La zona de destino está fuera de servicio.');
            }
            $lotes = $espacio->lotes($almacen->id, $datos['producto_id'])->lockForUpdate()->get();
            $origen = isset($datos['lote_id']) ? $lotes->firstWhere('id', $datos['lote_id']) ?? abort(404) : null;
            $disponible = $origen?->cantidad ?? (($kardex->ultimo($datos['producto_id'], $almacen->id, true)?->cantidad_balance ?? 0)
                - $lotes->sum('cantidad'));
            if ($datos['cantidad'] > $disponible) {
                $espacio->rechazar('La cantidad supera el saldo disponible para ubicar.');
            }
            $ocupadas = array_sum($espacio->ocupacion($zona->id, true));
            $reserva = isset($datos['reserva_id']) ? DB::table('reservas_zona')->where([
                'id' => $datos['reserva_id'], 'zona_id' => $zona->id,
            ])->whereNull('liberada_en')->lockForUpdate()->first() : null;
            if (isset($datos['reserva_id']) && !$reserva) {
                $espacio->rechazar('Elige una reserva activa de la zona de destino.');
            }
            $ocupadas -= $reserva->posiciones ?? 0;
            if ($origen && $origen->zona_id == $zona->id) {
                $ocupadas -= ceil($origen->cantidad / $origen->unidades_por_posicion)
                    - ceil(($origen->cantidad - $datos['cantidad']) / $origen->unidades_por_posicion);
            }
            if ($ocupadas + ceil($datos['cantidad'] / $datos['unidades_por_posicion']) > $zona->capacidad) {
                $espacio->rechazar('No hay suficientes posiciones libres en la zona elegida.');
            }
            $ingreso = $origen?->ingreso ?? $datos['ingreso'] ?? null;
            $vence = $origen?->vence ?? $datos['vence'] ?? null;
            $codigo = $origen?->codigo ?? $datos['codigo'] ?? null;
            if (!$ingreso || ($espacio->regla($almacen->id, $datos['producto_id'])?->rotacion === 'fefo' && (!$codigo || !$vence))) {
                $espacio->rechazar('Indica la fecha de ingreso. Para FEFO, registra también el código de lote y su vencimiento.');
            }
            if ($vence && $vence < $ingreso) {
                $espacio->rechazar('El vencimiento debe ser igual o posterior al ingreso.');
            }
            $motivo = $datos['motivo'] ?? null;
            if ($origen) {
                $espacio->reducir($origen, $datos['cantidad']);
                $espacio->anotar($origen->id, $origen->zona_id, 'retirado_de_zona', -$datos['cantidad'], motivo: $motivo);
            }
            $revisado = (bool) ($datos['revisado'] ?? false);
            $espacio->crearLote([
                'almacen_id' => $almacen->id, 'zona_id' => $zona->id, 'producto_id' => $datos['producto_id'],
                'codigo' => $codigo, 'ingreso' => $ingreso, 'vence' => $vence, 'cantidad' => $datos['cantidad'],
                'unidades_por_posicion' => $datos['unidades_por_posicion'],
                'bloqueado' => ($origen?->bloqueado ?? false) && !$revisado,
            ], $origen ? ($revisado && $origen->bloqueado ? 'revision_aprobada' : 'reubicado') : 'ubicado', motivo: $motivo);
            if ($reserva) {
                DB::table('reservas_zona')->where('id', $reserva->id)->update(['liberada_en' => now(), 'updated_at' => now()]);
            }
        }, 3);

        return $this->volver($almacen, 'Ubicación registrada en el historial.');
    }

    public function reservar(Request $request, Almacenes $almacen, EspacioAlmacen $espacio)
    {
        $this->autorizar($request, $almacen);
        $datos = $request->validate(['zona_id' => 'required|integer', 'posiciones' => 'required|integer|min:1|max:1000000',
            'motivo' => 'required|string|max:180']);
        DB::transaction(function () use ($datos, $almacen, $espacio) {
            Almacenes::bloquearActivos([$almacen->id], 'items');
            $zona = $this->zonaBloqueada($almacen, $datos['zona_id']);
            if (!$zona->en_servicio) {
                $espacio->rechazar('La zona está fuera de servicio.');
            }
            if (array_sum($espacio->ocupacion($zona->id, true)) + $datos['posiciones'] > $zona->capacidad) {
                $espacio->rechazar('La reserva supera las posiciones libres.');
            }
            DB::table('reservas_zona')->insert($datos + ['created_at' => now(), 'updated_at' => now()]);
        }, 3);

        return $this->volver($almacen, 'Espacio reservado.');
    }

    public function liberar(Request $request, Almacenes $almacen, int $reserva)
    {
        $this->autorizar($request, $almacen);
        $zonas = DB::table('zonas_almacen')->where('almacen_id', $almacen->id)->select('id');
        abort_unless(DB::table('reservas_zona')->whereIn('zona_id', $zonas)->where('id', $reserva)
            ->whereNull('liberada_en')->update(['liberada_en' => now(), 'updated_at' => now()]), 404);

        return $this->volver($almacen, 'Reserva liberada.');
    }

    private function zonaBloqueada(Almacenes $almacen, int $zona): object
    {
        return DB::table('zonas_almacen')->where(['almacen_id' => $almacen->id, 'id' => $zona])->lockForUpdate()->firstOrFail();
    }

    private function autorizar(Request $request, Almacenes $almacen): void
    {
        abort_unless($almacen->archivado_en === null && $request->user()->puedeOperarAlmacen($almacen->id), 403);
    }

    private function volver(Almacenes $almacen, string $mensaje)
    {
        return to_route('admin.espacio.index', ['sede' => $almacen->id])->with('status', $mensaje);
    }
}
