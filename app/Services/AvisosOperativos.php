<?php

namespace App\Services;

use App\Events\CambioEnPanel;
use App\Models\Almacenes;
use App\Models\User;
use App\Notifications\AvisoOperativo;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AvisosOperativos
{
    public function __construct(private Kardex $kardex, private ReposicionInventario $reposicion) {}

    public static function consultaPara(?User $usuario): MorphMany
    {
        abort_unless($usuario?->activo && app(Modulos::class)->habilitado('avisos'), 403);

        return $usuario->notifications()->where('type', AvisoOperativo::class)
            ->whereIn('data->tipo', self::tiposPara($usuario))
            ->when($usuario->limiteAlmacen(), fn ($consulta, $almacen) => $consulta->where('data->almacen_id', $almacen));
    }

    public function generar(): int
    {
        if (!app(Modulos::class)->habilitado('avisos')) {
            return 0;
        }

        return Cache::lock('control:generar-avisos', 600)->get(function () {
            $candidatos = $this->pendientes();
            $emitidos = 0;
            User::where('activo', true)->chunkById(100, function ($usuarios) use ($candidatos, &$emitidos) {
                foreach ($usuarios as $usuario) {
                    $emitidos += $this->actualizarUsuario($usuario, $candidatos);
                }
            });
            return $emitidos;
        }) ?? 0;
    }

    public static function tiposPara(User $usuario): array
    {
        $tipos = [
            'stock',
            ...($usuario->can('gestionar-catalogos') ? ['conteos', 'resumen'] : []),
            ...($usuario->can('registrar-compras') || $usuario->can('mover-inventario') ? ['riesgo_stock'] : []),
            ...($usuario->can('registrar-compras') ? ['ordenes'] : []),
            ...($usuario->can('consultar-auditoria') ? ['acceso', 'auditoria'] : []),
        ];
        $modulos = app(Modulos::class);

        return array_values(array_filter($tipos, fn (string $tipo) => match ($tipo) {
            'stock' => $modulos->habilitado('inventario'),
            'riesgo_stock' => app(ReposicionInventario::class)->disponible(false),
            'conteos', 'ordenes', 'auditoria' => $modulos->habilitado($tipo),
            'acceso' => $modulos->habilitado('auditoria'),
            'resumen' => $modulos->habilitado('ventas') || $modulos->habilitado('compras'),
        }));
    }

    public function resumenSemanal(): int
    {
        $modulos = app(Modulos::class);
        if (!$modulos->habilitado('avisos') || (!$modulos->habilitado('ventas') && !$modulos->habilitado('compras'))) {
            return 0;
        }

        return Cache::lock('control:resumen-semanal', 600)->get(function () {
            $hasta = now()->startOfWeek();
            $desde = $hasta->copy()->subWeek();
            $semana = $desde->toDateString();
            $periodo = fn (string $tabla) => DB::table($tabla)->where('created_at', '>=', $desde)
                ->where('created_at', '<', $hasta)->selectRaw('almacen_id, COUNT(*) as cantidad')
                ->groupBy('almacen_id')->pluck('cantidad', 'almacen_id');
            $ventas = $periodo('ventas');
            $compras = $periodo('compras');
            $emitidos = 0;
            User::where('activo', true)->chunkById(100, function ($usuarios) use ($ventas, $compras, $semana, &$emitidos) {
                foreach ($usuarios as $usuario) {
                    if (!$usuario->can('gestionar-catalogos') || $usuario->notifications()
                        ->where('type', AvisoOperativo::class)->where('data->semana', $semana)->exists()) {
                        continue;
                    }
                    $almacen = $usuario->limiteAlmacen();
                    $cantidadVentas = $almacen ? $ventas->get($almacen, 0) : $ventas->sum();
                    $cantidadCompras = $almacen ? $compras->get($almacen, 0) : $compras->sum();
                    $this->emitir($usuario, [
                        'tipo' => 'resumen', 'almacen_id' => $almacen, 'semana' => $semana,
                        'titulo' => 'Resumen semanal',
                        'mensaje' => "{$cantidadVentas} ventas y {$cantidadCompras} compras registradas en la semana del {$semana}.",
                        'ruta' => route('admin.dashboard', absolute: false),
                    ]);
                    $emitidos++;
                }
            });
            return $emitidos;
        }) ?? 0;
    }

    private function pendientes(): array
    {
        $almacenes = Almacenes::pluck('nombre', 'id');
        $stock = DB::query()->fromSub($this->kardex->existencias(), 'saldos')
            ->whereColumn('cantidad', '<=', 'stock_minimo')->where('stock_minimo', '>', 0)
            ->orderBy('producto_id')->get(['producto_id as id', 'almacen_id']);
        $conteos = DB::table('conteos_inventario')->where('estado', 'pendiente')->orderBy('id')->get(['id', 'almacen_id']);
        $ordenes = DB::table('ordenes_compras')->whereIn('estado', ['emitida', 'parcial'])->orderBy('id')->get(['id', 'almacen_id']);
        $bloqueos = DB::table('auditoria_pendiente')->where('tipo_evento', 'bloqueo')
            ->where('modulo_afectado', 'autenticacion')->where('created_at', '>=', now('UTC')->subDay())
            ->orderBy('id')->get(['id', 'almacen_id']);
        $atrasados = DB::table('auditoria_pendiente')->whereNull('entregado_at')
            ->where('created_at', '<', now('UTC')->subMinutes(5))->count();

        $avisos = [
            ...$this->agrupar($stock, $almacenes, 'stock', 'Stock bajo', 'productos alcanzaron su mínimo de stock', 'admin.inventarios.index'),
            ...$this->agrupar($conteos, $almacenes, 'conteos', 'Conteos pendientes', 'conteos esperan revisión', 'admin.conteos.index'),
            ...$this->agrupar($ordenes, $almacenes, 'ordenes', 'Órdenes por recibir', 'órdenes tienen mercadería pendiente', 'admin.ordenes.index'),
            ...$this->agrupar($bloqueos, $almacenes, 'acceso', 'Bloqueos de acceso', 'bloqueos registrados en las últimas 24 horas', 'admin.auditoria.index'),
        ];
        if ($this->reposicion->disponible(false)) {
            $riesgos = $this->reposicion->calcular(null)->where('riesgo', true)
                ->sortBy('id')->map(fn ($fila) => (object) ['id' => $fila['id'], 'almacen_id' => $fila['almacen_id']]);
            $avisos += $this->agrupar($riesgos, $almacenes, 'riesgo_stock', 'Riesgo de agotamiento',
                'productos podrían agotarse antes de reponerse', 'admin.reposicion.index');
        }
        if ($atrasados) {
            $avisos['auditoria:global'] = [
                'tipo' => 'auditoria', 'almacen_id' => null, 'titulo' => 'Auditoría pendiente de entrega',
                'mensaje' => "{$atrasados} eventos llevan más de cinco minutos pendientes de sincronización.",
                'ruta' => route('admin.auditoria.index', absolute: false), 'huella' => 'atrasada',
            ];
        }

        return $avisos;
    }

    private function agrupar(Collection $registros, Collection $almacenes, string $tipo, string $titulo, string $mensaje, string $ruta): array
    {
        return $registros->groupBy('almacen_id')->mapWithKeys(function (Collection $filas, $id) use ($almacenes, $tipo, $titulo, $mensaje, $ruta) {
            $almacen = $id === '' ? null : (int) $id;
            $sede = $almacenes->get($almacen, 'Vista general');
            return [$tipo.':'.$id => [
                'tipo' => $tipo, 'almacen_id' => $almacen, 'titulo' => $titulo,
                'mensaje' => $sede.' · '.$filas->count().' '.$mensaje.'.',
                'ruta' => route($ruta, $tipo === 'riesgo_stock' ? [
                    'almacen_id' => $almacen, 'solo_riesgos' => 1,
                ] : [], absolute: false),
                'huella' => hash('sha256', $filas->pluck('id')->implode(',')),
            ]];
        })->all();
    }

    private function actualizarUsuario(User $usuario, array $avisos): int
    {
        $tipos = self::tiposPara($usuario);
        $limite = $usuario->limiteAlmacen();
        $avisos = array_filter($avisos, fn ($aviso) => in_array($aviso['tipo'], $tipos, true)
            && ($limite === null || $aviso['almacen_id'] === $limite));
        $huellas = array_map(fn ($aviso) => $aviso['huella'], $avisos);

        return DB::transaction(function () use ($usuario, $avisos, $huellas) {
            $consulta = DB::table('control_estado_avisos')->where('user_id', $usuario->id);
            $anteriores = json_decode($consulta->value('huellas') ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            if ($huellas === $anteriores) {
                return 0;
            }
            $emitidos = 0;
            foreach (array_diff_assoc($huellas, $anteriores) as $clave => $huella) {
                $aviso = $avisos[$clave];
                unset($aviso['huella']);
                $this->emitir($usuario, $aviso);
                $emitidos++;
            }
            DB::table('control_estado_avisos')->updateOrInsert(['user_id' => $usuario->id], [
                'huellas' => json_encode($huellas, JSON_THROW_ON_ERROR),
            ]);
            return $emitidos;
        }, 3);
    }

    private function emitir(User $usuario, array $aviso): void
    {
        $usuario->notify(new AvisoOperativo($aviso));
        if (config('broadcasting.default') === 'reverb') {
            event(new CambioEnPanel('avisos-cambio', ['control.usuarios.'.$usuario->id]));
        }
    }
}
