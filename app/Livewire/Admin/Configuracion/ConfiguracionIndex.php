<?php

namespace App\Livewire\Admin\Configuracion;

use App\Models\ConfiguracionesSistema;
use App\Models\FactoresEstacionales;
use App\Models\RegistroAuditoria;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class ConfiguracionIndex extends Component
{
    public $pestanaActiva = 'identidad'; // 'identidad' | 'operacion' | 'estacionalidad' | 'avanzado'

    // Formulario para nuevo parámetro Zero-Code
    public $nueva_clave = '';
    public $nuevo_valor = '';
    public $nuevo_tipo = 'texto';
    public $nuevo_grupo = 'general';
    public $nueva_descripcion = '';
    public $mostrarModalNuevoParametro = false;

    // Valores editables de parámetros en memoria (id => valor)
    public $valores = [];

    // Mapeo directo por clave para acceso rápido en formularios intuitivos
    public $configClaves = [];

    // Valores editables de factores estacionales
    public $factores = [];

    public function mount()
    {
        $this->cargarDatos();
    }

    public function cargarDatos()
    {
        $configs = ConfiguracionesSistema::all();
        foreach ($configs as $cfg) {
            $this->valores[$cfg->id] = $cfg->valor;
            $this->configClaves[$cfg->clave] = $cfg->valor;
        }

        $factoresDb = FactoresEstacionales::all();
        foreach ($factoresDb as $f) {
            $this->factores[$f->id] = [
                'multiplicador' => $f->multiplicador_demanda,
                'estado' => $f->estado,
            ];
        }
    }

    public function guardarParametroPorClave($clave)
    {
        $config = ConfiguracionesSistema::where('clave', $clave)->first();
        if (!$config) return;

        $valorAnterior = $config->valor;
        $nuevoValor = $this->configClaves[$clave] ?? '';

        $config->update(['valor' => $nuevoValor]);
        $this->valores[$config->id] = $nuevoValor;

        // Invalidar caché
        Cache::forget("config:{$config->almacen_id}:{$config->clave}");
        Cache::forget("config::{$config->clave}");

        // Registro de auditoría
        RegistroAuditoria::registrar(
            'actualizacion',
            'parametros',
            $config->id,
            ['clave' => $config->clave, 'valor' => $valorAnterior],
            ['clave' => $config->clave, 'valor' => $nuevoValor]
        );

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Parámetro Actualizado',
            'text' => "El parámetro '{$config->clave}' se actualizó correctamente.",
        ]);
    }

    public function guardarGrupoIdentidad()
    {
        $clavesIdentidad = [
            'empresa.nombre_sistema',
            'empresa.lema',
            'empresa.icono_clase',
            'empresa.razon_social',
            'empresa.nit',
            'empresa.telefono',
            'empresa.direccion',
            'impresion.pie_ticket',
        ];

        foreach ($clavesIdentidad as $clave) {
            if (isset($this->configClaves[$clave])) {
                $config = ConfiguracionesSistema::where('clave', $clave)->first();
                if ($config) {
                    $anterior = $config->valor;
                    $nuevo = $this->configClaves[$clave];
                    if ($anterior !== $nuevo) {
                        $config->update(['valor' => $nuevo]);
                        $this->valores[$config->id] = $nuevo;
                        Cache::forget("config:{$config->almacen_id}:{$config->clave}");
                        Cache::forget("config::{$config->clave}");

                        RegistroAuditoria::registrar(
                            'actualizacion',
                            'parametros',
                            $config->id,
                            ['clave' => $clave, 'valor' => $anterior],
                            ['clave' => $clave, 'valor' => $nuevo]
                        );
                    }
                }
            }
        }

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Identidad Actualizada',
            'text' => 'Los datos corporativos y de marca se guardaron con éxito en todo el sistema.',
        ]);
    }

    public function guardarGrupoOperacion()
    {
        $clavesOperacion = [
            'pos.permitir_negativos',
            'inventario.dias_reposicion_lead_time',
            'notificaciones.chat_id_telegram',
        ];

        foreach ($clavesOperacion as $clave) {
            if (isset($this->configClaves[$clave])) {
                $config = ConfiguracionesSistema::where('clave', $clave)->first();
                if ($config) {
                    $anterior = $config->valor;
                    $nuevo = $this->configClaves[$clave];
                    if ($anterior !== $nuevo) {
                        $config->update(['valor' => $nuevo]);
                        $this->valores[$config->id] = $nuevo;
                        Cache::forget("config:{$config->almacen_id}:{$config->clave}");
                        Cache::forget("config::{$config->clave}");

                        RegistroAuditoria::registrar(
                            'actualizacion',
                            'parametros',
                            $config->id,
                            ['clave' => $clave, 'valor' => $anterior],
                            ['clave' => $clave, 'valor' => $nuevo]
                        );
                    }
                }
            }
        }

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Políticas Operativas Actualizadas',
            'text' => 'Las reglas comerciales y límites de inventario fueron actualizados.',
        ]);
    }

    public function guardarParametro($id)
    {
        $config = ConfiguracionesSistema::find($id);
        if (!$config) return;

        $valorAnterior = $config->valor;
        $nuevoValor = $this->valores[$id] ?? '';

        $config->update(['valor' => $nuevoValor]);
        $this->configClaves[$config->clave] = $nuevoValor;

        // Invalidar caché
        Cache::forget("config:{$config->almacen_id}:{$config->clave}");
        Cache::forget("config::{$config->clave}");

        // Registro de auditoría
        RegistroAuditoria::registrar(
            'actualizacion',
            'parametros',
            $config->id,
            ['clave' => $config->clave, 'valor' => $valorAnterior],
            ['clave' => $config->clave, 'valor' => $nuevoValor]
        );

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Parámetro Actualizado',
            'text' => "El parámetro '{$config->clave}' se actualizó sin tocar código y surte efecto de inmediato.",
        ]);
    }

    public function crearParametro()
    {
        $this->validate([
            'nueva_clave' => 'required|string|unique:configuraciones_sistema,clave|max:100',
            'nuevo_valor' => 'required|string',
            'nuevo_tipo' => 'required|in:texto,numero,booleano,json',
            'nuevo_grupo' => 'required|string|max:50',
            'nueva_descripcion' => 'nullable|string|max:255',
        ]);

        $creado = ConfiguracionesSistema::create([
            'clave' => $this->nueva_clave,
            'valor' => $this->nuevo_valor,
            'tipo_dato' => $this->nuevo_tipo,
            'grupo' => $this->nuevo_grupo,
            'descripcion' => $this->nueva_descripcion,
        ]);

        RegistroAuditoria::registrar(
            'creacion',
            'parametros',
            $creado->id,
            null,
            $creado->toArray()
        );

        $this->reset(['nueva_clave', 'nuevo_valor', 'nuevo_tipo', 'nuevo_grupo', 'nueva_descripcion', 'mostrarModalNuevoParametro']);
        $this->cargarDatos();

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Parámetro Registrado',
            'text' => 'El nuevo parámetro dinámico está disponible en el sistema.',
        ]);
    }

    public function guardarFactor($id)
    {
        $factor = FactoresEstacionales::find($id);
        if (!$factor) return;

        $anterior = [
            'multiplicador' => $factor->multiplicador_demanda,
            'estado' => $factor->estado,
        ];

        $nuevoMultiplicador = (float) ($this->factores[$id]['multiplicador'] ?? 1.0);
        $nuevoEstado = $this->factores[$id]['estado'] ?? 'activo';

        $factor->update([
            'multiplicador_demanda' => $nuevoMultiplicador,
            'estado' => $nuevoEstado,
        ]);

        RegistroAuditoria::registrar(
            'actualizacion',
            'estacionalidad',
            $factor->id,
            $anterior,
            ['multiplicador' => $nuevoMultiplicador, 'estado' => $nuevoEstado]
        );

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Factor Calibrado',
            'text' => "El factor estacional '{$factor->nombre_evento}' fue actualizado para el motor predictivo de IA.",
        ]);
    }

    public function render()
    {
        $parametrosPorGrupo = ConfiguracionesSistema::all()->groupBy('grupo');
        $factoresLista = FactoresEstacionales::all();

        return view('livewire.admin.configuracion.configuracion-index', [
            'grupos' => $parametrosPorGrupo,
            'factoresLista' => $factoresLista,
        ]);
    }
}
