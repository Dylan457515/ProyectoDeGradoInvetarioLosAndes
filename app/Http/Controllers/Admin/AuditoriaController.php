<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArchivoReporte;
use App\Services\Auditoria;
use App\Services\ConsultaAuditoria;
use App\Services\HistorialAuditoria;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuditoriaController extends Controller
{
    public function index()
    {
        return view('admin.auditoria.index');
    }

    public function historial(Request $request, string $documento, int $registro, ConsultaAuditoria $consulta)
    {
        $historial = $this->documento($request, $consulta, $documento, $registro);
        return view('admin.auditoria.index', compact('historial'));
    }

    public function exportar(Request $request, ConsultaAuditoria $consulta, ArchivoReporte $archivo, Auditoria $auditoria)
    {
        $datos = $request->validate($consulta->reglas($request->all()) + [
            'formato' => 'required|in:pdf,xlsx,imprimir',
            'documento' => ['nullable', 'required_with:registro', Rule::in(array_keys(HistorialAuditoria::DOCUMENTOS))],
            'registro' => 'nullable|required_with:documento|integer|min:1',
        ]);
        $usuario = $request->user();
        $formato = $datos['formato'];
        $documento = $datos['documento'] ?? null;
        $registro = isset($datos['registro']) ? (int) $datos['registro'] : null;
        $historial = $documento ? $this->documento($request, $consulta, $documento, $registro) : null;
        $limite = $formato === 'xlsx' ? 10000 : 1000;

        try {
            $eventos = $consulta->consulta($usuario, $datos, $documento, $registro)
                ->orderByDesc('created_at')->orderByDesc('id')->limit($limite + 1)->get();
        } catch (QueryException $error) {
            report($error);
            throw ValidationException::withMessages(['formato' => 'La base de auditoría está temporalmente inaccesible.']);
        }
        if ($eventos->count() > $limite) {
            throw ValidationException::withMessages(['formato' => "Este formato admite hasta {$limite} eventos. Acota las fechas o agrega otro filtro."]);
        }

        $filas = $eventos->map(fn ($evento) => [
            $evento->created_at->copy()->setTimezone(ConsultaAuditoria::ZONA)->format('d/m/Y H:i:s'),
            $evento->user?->name ?? ($evento->user_id ? 'Usuario #'.$evento->user_id : 'Sistema'),
            $evento->almacen?->nombre ?? ($evento->almacen_id ? 'Almacén #'.$evento->almacen_id : 'Global'),
            ConsultaAuditoria::etiquetaEvento($evento),
            ConsultaAuditoria::MODULOS[$evento->modulo_afectado] ?? ConsultaAuditoria::etiqueta($evento->modulo_afectado),
            $evento->id_registro_afectado ? '#'.$evento->id_registro_afectado : '—',
            Str::limit(implode(', ', array_column(ConsultaAuditoria::cambios($evento), 0)), 200),
        ])->all();
        $columnas = [
            ['Fecha en Bolivia', 'texto', 23], ['Usuario', 'texto', 24], ['Sede', 'texto', 22],
            ['Evento', 'texto', 25], ['Módulo', 'texto', 26], ['Registro', 'texto', 12],
            ['Campos modificados', 'texto', 44],
        ];
        $contexto = $historial['titulo'] ?? 'Eventos de la consulta';
        if (!empty($datos['desde']) || !empty($datos['hasta'])) {
            $contexto .= ' | '.($datos['desde'] ?? 'Inicio del registro').' a '.($datos['hasta'] ?? 'Actualidad');
        }
        $reporte = $archivo->entregar($formato, 'Bitácora de auditoría', $contexto, $columnas, $filas, 'Eventos: '.count($filas));
        $auditoria->registrar([
            'user_id' => $usuario->id, 'almacen_id' => $usuario->limiteAlmacen() ?? ($datos['sucursal_id'] ?? null),
            'tipo_evento' => 'exportacion', 'modulo_afectado' => 'auditoria',
            'valores_nuevos' => [
                'formato' => $formato, 'cantidad_eventos' => count($filas),
                'desde' => $datos['desde'] ?? null, 'hasta' => $datos['hasta'] ?? null,
                'documento' => $documento, 'registro' => $registro,
            ],
        ]);
        return $formato === 'imprimir' ? response($reporte)->header('Cache-Control', 'private, no-store') : $reporte;
    }

    private function documento(Request $request, ConsultaAuditoria $consulta, string $tipo, int $id): array
    {
        abort_unless(isset(HistorialAuditoria::DOCUMENTOS[$tipo]), 404);
        $usuario = $request->user();
        $alcance = $consulta->alcance($usuario);
        try {
            $evento = $alcance->where('modulo_afectado', $tipo)->where('id_registro_afectado', $id)->latest('id')->first();
        } catch (QueryException $error) {
            report($error);
            abort(503, 'La base de auditoría está temporalmente inaccesible.');
        }
        $modelo = HistorialAuditoria::DOCUMENTOS[$tipo];
        $fila = $evento?->valores_nuevos ?? $evento?->valores_anteriores;
        if ($fila === null) {
            $fila = $modelo::query()->when($usuario->limiteAlmacen(), fn ($q, $id) => $q->where('almacen_id', $id))
                ->findOrFail($id, ['serie', 'correlativo'])->toArray();
        }
        $referencia = isset($fila['serie'], $fila['correlativo']) ? $fila['serie'].'-'.$fila['correlativo'] : '#'.$id;
        return ['tipo' => $tipo, 'id' => $id, 'titulo' => ConsultaAuditoria::MODULOS[$tipo].' · '.$referencia];
    }
}
