<?php

namespace App\Services;

use App\Models\Categorias;
use App\Models\ConteoInventario;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConsultaAuditoria
{
    public const ZONA = 'America/La_Paz';
    public const CAMPOS = ['sucursal_id', 'tipo_evento', 'modulo', 'search', 'usuario', 'desde', 'hasta', 'comprobante'];
    public const ALERTAS = [
        'alertas_acceso' => 'Acceso',
        'anulaciones' => 'Anulaciones',
        'ajustes_inventario' => 'Ajustes de inventario',
        'cambios_permisos' => 'Permisos y seguridad',
    ];
    public const MODULOS = [
        'autenticacion' => 'Autenticación', 'users' => 'Usuarios', 'auditoria' => 'Auditoría',
        'ventas' => 'Ventas', 'compras' => 'Compras', 'ordenes_compras' => 'Órdenes de compra',
        'orden_compra_lineas' => 'Partidas de órdenes', 'inventarios' => 'Inventario / Kárdex',
        'conteos_inventario' => 'Conteos físicos', 'conteo_inventario_lineas' => 'Partidas de conteo',
        'reversiones' => 'Devoluciones y anulaciones', 'reversion_lineas' => 'Partidas de reversión',
        'detalles_productos' => 'Partidas de comprobante', 'transferencias' => 'Transferencias',
        'turnos_caja' => 'Caja', 'configuraciones_sistema' => 'Ajustes', 'credenciales_integraciones' => 'Claves API',
        'tokens_api' => 'Tokens API', 'factores_estacionales' => 'Factores estacionales',
        'predicciones_demanda' => 'Pronóstico', 'notificaciones' => 'Notificaciones',
        'productos' => 'Productos', 'categorias' => 'Categorías', 'almacenes' => 'Almacenes',
        'clientes' => 'Clientes', 'proveedores' => 'Proveedores', 'identidades' => 'Identidades',
        'cotizaciones' => 'Cotizaciones', 'movimientos' => 'Movimientos', 'razones' => 'Razones', 'imagenes' => 'Imágenes',
    ];
    public const EVENTOS = [
        'creacion' => 'Creación', 'actualizacion' => 'Actualización', 'eliminacion' => 'Eliminación',
        'login' => 'Inicio de sesión', 'intentos_fallidos' => 'Intentos fallidos repetidos',
        'bloqueo' => 'Bloqueo de acceso', 'ajuste_inventario' => 'Ajuste de inventario',
        'vinculacion_google' => 'Vinculación con Google', 'exportacion' => 'Exportación',
    ];

    public function __construct(private HistorialAuditoria $historial) {}

    public function reglas(array $filtros): array
    {
        return [
            'sucursal_id' => 'nullable|integer|min:1',
            'tipo_evento' => 'nullable|string|max:32',
            'modulo' => 'nullable|string|max:64',
            'search' => 'nullable|string|max:100',
            'usuario' => 'nullable|string|max:100',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when(filled($filtros['desde'] ?? null), 'after_or_equal:desde')],
            'comprobante' => ['nullable', 'string', 'max:50', 'regex:/^.+-[0-9]{1,18}$/u'],
        ];
    }

    public function alcance(User $usuario): Builder
    {
        abort_unless($usuario->can('consultar-auditoria') && app(Modulos::class)->habilitado('auditoria'), 403);
        return RegistroAuditoria::query()->when($usuario->limiteAlmacen(),
            fn (Builder $q, int $almacen) => $q->where('almacen_id', $almacen));
    }

    public function consulta(User $usuario, array $filtros, ?string $documento = null, ?int $registro = null): Builder
    {
        $alcance = $this->alcance($usuario);
        $consulta = (clone $alcance)->with(['user', 'almacen']);
        foreach (['sucursal_id' => 'almacen_id', 'modulo' => 'modulo_afectado'] as $filtro => $columna) {
            if (filled($filtros[$filtro] ?? null)) {
                $consulta->where($columna, $filtros[$filtro]);
            }
        }
        foreach (['desde' => '>=', 'hasta' => '<'] as $filtro => $comparacion) {
            if (!empty($filtros[$filtro])) {
                $fecha = CarbonImmutable::parse($filtros[$filtro], self::ZONA)->startOfDay();
                $consulta->where('created_at', $comparacion, ($filtro === 'hasta' ? $fecha->addDay() : $fecha)->utc());
            }
        }
        if (!empty($filtros['tipo_evento'])) {
            $this->evento($consulta, $filtros['tipo_evento']);
        }
        if (!empty($filtros['usuario'])) {
            $consulta->where(fn (Builder $q) => $this->actor($q, trim($filtros['usuario'])));
        }
        if (!empty($filtros['search'])) {
            $busqueda = trim($filtros['search']);
            $consulta->where(fn (Builder $q) => $this->actor($q, $busqueda)
                ->orWhere('direccion_ip', 'like', "%{$busqueda}%")->orWhere('modulo_afectado', 'like', "%{$busqueda}%"));
        }
        if (!empty($filtros['comprobante'])) {
            $this->historial->porComprobante($consulta, $alcance, trim($filtros['comprobante']));
        }
        if ($documento !== null) {
            abort_unless(isset(HistorialAuditoria::DOCUMENTOS[$documento]) && $registro > 0, 404);
            $this->historial->agregar($consulta, $alcance, $documento, [$registro]);
        }
        return $consulta;
    }

    private function actor(Builder $q, string $busqueda): Builder
    {
        if (preg_match('/^#?[0-9]{1,18}$/', $busqueda)) {
            return $q->where('user_id', (int) ltrim($busqueda, '#'));
        }
        $ids = User::query()->where('name', 'like', "%{$busqueda}%")->orWhere('email', 'like', "%{$busqueda}%")
            ->orderBy('id')->pluck('id');
        return $q->whereIn('user_id', $ids);
    }

    private function evento(Builder $q, string $evento): void
    {
        match ($evento) {
            'alertas_acceso' => $q->where('modulo_afectado', 'autenticacion')->whereIn('tipo_evento', ['intentos_fallidos', 'bloqueo']),
            'anulaciones' => $q->where('modulo_afectado', 'reversiones')->where('valores_nuevos->tipo', 'anulacion'),
            'ajustes_inventario' => $q->where(fn (Builder $q) => $q->where('tipo_evento', 'ajuste_inventario')
                ->orWhere(fn (Builder $q) => $q->where('modulo_afectado', 'inventarios')
                    ->where('valores_nuevos->inventariable_type', (new ConteoInventario)->getMorphClass()))),
            'cambios_permisos' => $q->where(fn (Builder $q) => $q->whereIn('modulo_afectado', ['tokens_api', 'credenciales_integraciones'])
                ->orWhere(fn (Builder $q) => $q->where('modulo_afectado', 'users')->where('tipo_evento', 'actualizacion')
                    ->where(function (Builder $cambios) {
                        foreach (['rol', 'activo', 'almacen_id'] as $campo) {
                            $antes = 'valores_anteriores->'.$campo;
                            $despues = 'valores_nuevos->'.$campo;
                            $cambios->orWhereColumn($antes, '<>', $despues)
                                ->orWhere(fn (Builder $q) => $q->whereNull($antes)->whereNotNull($despues))
                                ->orWhere(fn (Builder $q) => $q->whereNotNull($antes)->whereNull($despues));
                        }
                    }))),
            default => $q->where('tipo_evento', $evento),
        };
    }

    public static function cambios(RegistroAuditoria $registro): array
    {
        $cambios = self::camposModificados($registro);
        $ids = collect(Arr::only($cambios, ['categoria_id', 'categoria_padre_id']))
            ->flatten()->filter(self::esIdCategoria(...))->unique()->all();
        $nombres = $ids ? Categorias::whereKey($ids)->pluck('nombre', 'id')->all() : [];

        return collect($cambios)->map(function (array $valores, string $campo) use ($nombres) {
            [$anterior, $nuevo] = $valores;
            if (in_array($campo, ['categoria_id', 'categoria_padre_id'], true)) {
                return [self::etiqueta($campo), self::valorCategoria($anterior, $nombres), self::valorCategoria($nuevo, $nombres)];
            }

            return [self::etiqueta($campo), self::valor($anterior), self::valor($nuevo)];
        })->values()->all();
    }

    public static function etiquetasCambios(RegistroAuditoria $registro): array
    {
        return array_map(self::etiqueta(...), array_keys(self::camposModificados($registro)));
    }

    private static function camposModificados(RegistroAuditoria $registro): array
    {
        $antes = Arr::dot($registro->valores_anteriores ?? []);
        $despues = Arr::dot($registro->valores_nuevos ?? []);
        $cambios = [];
        foreach (array_unique([...array_keys($antes), ...array_keys($despues)]) as $campo) {
            if (preg_match('/(?:^|\.)(?:id|created_at|updated_at|password[^.]*|[^.]*token|[^.]*secret[^.]*|api_key|clave_api|two_factor[^.]*)($|\.)/i', $campo)) {
                continue;
            }
            $anterior = $antes[$campo] ?? null;
            $nuevo = $despues[$campo] ?? null;
            if ($anterior !== $nuevo || array_key_exists($campo, $antes) !== array_key_exists($campo, $despues)) {
                $cambios[$campo] = [$anterior, $nuevo];
            }
        }
        return $cambios;
    }

    public static function etiqueta(string $campo): string
    {
        return match ($campo) {
            'stock_minimo' => 'Stock mínimo', 'name' => 'Nombre', 'email' => 'Correo electrónico',
            'categoria_id' => 'Categoría', 'categoria_padre_id' => 'Categoría superior',
            'almacen_id' => 'ID de almacén', 'producto_id' => 'ID de producto', 'activo' => 'Acceso activo',
            'cantidad_balance' => 'Saldo de inventario', 'cantidad_entrada' => 'Cantidad de entrada',
            'cantidad_salida' => 'Cantidad de salida',
            default => Str::ucfirst(str_replace(['_', '.'], [' ', ' / '], $campo)),
        };
    }

    public static function etiquetaEvento(RegistroAuditoria $registro): string
    {
        $nuevo = $registro->valores_nuevos ?? [];
        return match (true) {
            $registro->modulo_afectado === 'reversiones' && ($nuevo['tipo'] ?? '') === 'anulacion' => 'Anulación',
            $registro->modulo_afectado === 'reversiones' && ($nuevo['tipo'] ?? '') === 'devolucion' => 'Devolución',
            $registro->modulo_afectado === 'inventarios' && ($nuevo['inventariable_type'] ?? '') === (new ConteoInventario)->getMorphClass() => 'Ajuste de inventario',
            $registro->modulo_afectado === 'users' && $registro->tipo_evento === 'actualizacion'
                && Arr::only($registro->valores_anteriores ?? [], ['rol', 'activo', 'almacen_id']) !== Arr::only($nuevo, ['rol', 'activo', 'almacen_id']) => 'Cambio de permisos o acceso',
            default => self::EVENTOS[$registro->tipo_evento] ?? self::etiqueta($registro->tipo_evento),
        };
    }

    private static function valor(mixed $valor): string
    {
        return match (true) {
            $valor === null => '—',
            is_bool($valor) => $valor ? 'Sí' : 'No',
            $valor === [] => 'Sin elementos',
            default => (string) $valor,
        };
    }

    private static function esIdCategoria(mixed $valor): bool
    {
        return (is_int($valor) || is_string($valor)) && ctype_digit((string) $valor);
    }

    private static function valorCategoria(mixed $valor, array $nombres): string
    {
        if (!self::esIdCategoria($valor)) {
            return self::valor($valor);
        }

        return isset($nombres[$valor]) ? "{$nombres[$valor]} (#{$valor})" : "Categoría #{$valor}";
    }
}
