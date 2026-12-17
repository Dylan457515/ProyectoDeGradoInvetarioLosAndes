<?php

namespace App\Services;

use App\Models\ConfiguracionesSistema;
use Illuminate\Support\Facades\Cache;

class Ajustes
{
    public const CACHE = 'ajustes-globales';
    public const APARIENCIA = [
        'tema_panel' => ['panel.tema', AparienciaPanel::PREDETERMINADO, 'required|string', 'Tema del panel'],
        'panel_superior' => ['panel.superior', '#ffffff', ['required_if:tema_panel,personalizado', 'regex:'.AparienciaPanel::COLOR], 'Barra superior'],
        'panel_lateral' => ['panel.lateral', '#ffffff', ['required_if:tema_panel,personalizado', 'regex:'.AparienciaPanel::COLOR], 'Menú lateral'],
    ];
    public const SEGURIDAD = [
        'intentos_login' => ['seguridad.intentos_login', 3, 'required|integer|between:1,20', 'Intentos fallidos permitidos'],
        'minutos_bloqueo' => ['seguridad.minutos_bloqueo', 5, 'required|integer|between:1,60', 'Minutos de bloqueo'],
    ];
    public const CAMPOS = [
        'nombre' => ['empresa.nombre_sistema', 'Control', 'required|string|max:60', 'Nombre del sistema'],
        'empresa' => ['empresa.razon_social', 'Comercial Los Andes', 'required|string|max:120', 'Nombre comercial'],
        'lema' => ['empresa.lema', 'Control de inventarios', 'nullable|string|max:120', 'Subtítulo de acceso'],
        'nit' => ['empresa.nit', '', 'nullable|string|max:35', 'NIT'],
        'direccion' => ['empresa.direccion', '', 'nullable|string|max:180', 'Dirección'],
        'telefono' => ['empresa.telefono', '', 'nullable|string|max:45', 'Teléfono'],
        'pie' => ['impresion.pie_ticket', 'Gracias por su preferencia.', 'nullable|string|max:220', 'Pie de comprobante'],
        'papel' => ['reportes.papel', 'a4', 'required|in:a4,letter', 'Papel de reportes'],
        'ticket' => ['impresion.ancho_ticket', '80', 'required|in:58,80', 'Ancho de comprobante'],
        'color' => ['empresa.color', '#135CA8', 'required|regex:/^#[0-9a-fA-F]{6}$/', 'Color de marca'],
        'mostrar_logo' => ['marca.mostrar_logo', true, 'required|boolean', 'Mostrar logo'],
        'logo_login' => ['marca.logo_login', true, 'required|boolean', 'Mostrar en inicio de sesión'],
        'logo_panel' => ['marca.logo_panel', true, 'required|boolean', 'Mostrar en panel'],
        'logo_reportes' => ['marca.logo_reportes', true, 'required|boolean', 'Mostrar en reportes y comprobantes'],
        'encuadre' => ['marca.encuadre', 'contener', 'required|in:contener,rellenar', 'Encuadre'],
        'zoom' => ['marca.zoom', 100, 'required|integer|between:100,250', 'Tamaño'],
        'horizontal' => ['marca.horizontal', 50, 'required|integer|between:0,100', 'Posición horizontal'],
        'vertical' => ['marca.vertical', 50, 'required|integer|between:0,100', 'Posición vertical'],
        'minimo' => ['inventario.stock_minimo_predeterminado', 5, 'required|integer|between:0,1000000', 'Stock mínimo para productos nuevos'],
        'reposicion' => ['inventario.dias_reposicion_lead_time', 3, 'required|integer|between:0,90', 'Días de entrega del proveedor'],
        'cobertura' => ['inventario.dias_cobertura', 30, 'required|integer|between:1,180', 'Días que debe cubrir el inventario'],
        'serie_venta' => ['ventas.serie_predeterminada', 'V001', 'required|alpha_dash:ascii|max:30', 'Serie de ventas'],
        'serie_compra' => ['compras.serie_predeterminada', 'C001', 'required|alpha_dash:ascii|max:30', 'Serie de compras'],
    ];

    public function valores(): array
    {
        $campos = self::CAMPOS + self::SEGURIDAD;
        $predeterminados = array_map(fn ($campo) => $campo[1], $campos);
        $guardados = Cache::remember(self::CACHE, 3600, fn () => $this->leer($campos));

        return array_replace($predeterminados, $guardados, $this->leer(self::APARIENCIA));
    }

    private function leer(array $campos): array
    {
        $persistidos = ConfiguracionesSistema::whereNull('almacen_id')
            ->whereIn('clave', array_column($campos, 0))->get()->keyBy('clave');

        return array_map(fn ($campo) => $persistidos->get($campo[0])?->valorTipado() ?? $campo[1], $campos);
    }

    public function guardar(array $datos, array $campos = self::CAMPOS): void
    {
        foreach ($campos as $campo => [$clave, $valorInicial, , $etiqueta]) {
            $tipo = match (gettype($valorInicial)) {
                'boolean' => 'booleano', 'integer' => 'numero', default => 'texto',
            };
            ConfiguracionesSistema::updateOrCreate(['clave' => $clave, 'almacen_id' => null], [
                'valor' => (string) ($datos[$campo] ?? ''),
                'tipo_dato' => $tipo, 'grupo' => 'sistema', 'descripcion' => $etiqueta,
            ]);
        }
    }

    public function restablecer(): void
    {
        $campos = self::CAMPOS + self::SEGURIDAD + self::APARIENCIA;
        $this->guardar(array_map(fn ($campo) => $campo[1], $campos), $campos);
    }
}
