<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use App\Models\User;
use App\Rules\NombrePersona;
use App\Rules\TelefonoContacto;
use App\Services\AccesoUsuarios;
use App\Services\IntentosIngreso;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UsuarioController extends Controller
{
    public function index(Request $request, IntentosIngreso $intentos)
    {
        $busqueda = $request->validate(['buscar' => 'nullable|string|max:100'])['buscar'] ?? '';
        $usuarios = User::with('almacen')
            ->when($busqueda, fn ($query) => $query->where(fn ($q) =>
                $q->where('name', 'like', "%{$busqueda}%")->orWhere('email', 'like', "%{$busqueda}%")))
            ->orderBy('name')->paginate(20)->withQueryString();
        $bloqueos = $usuarios->getCollection()->mapWithKeys(fn (User $usuario) => [
            $usuario->id => $usuario->activo && $intentos->bloqueado($usuario->email),
        ]);
        return view('admin.usuarios.index', compact('usuarios', 'busqueda', 'bloqueos'));
    }

    public function desbloquear(Request $request, User $usuario, IntentosIngreso $intentos)
    {
        $filtros = $request->validate(['buscar' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);

        try {
            $desbloqueado = $intentos->desbloquear($usuario, $request->user());
        } catch (LockTimeoutException) {
            return to_route('admin.usuarios.index', $filtros)
                ->withErrors(['desbloqueo' => 'Hay un intento de acceso en curso. Vuelve a intentar en unos segundos.']);
        }

        return to_route('admin.usuarios.index', $filtros)->with('status', $desbloqueado
            ? "Se quitó el bloqueo temporal de {$usuario->name}."
            : "{$usuario->name} ya no tiene un bloqueo temporal que se pueda quitar.");
    }

    public function create()
    {
        return $this->formulario(new User(['activo' => true, 'rol' => User::ROLE_VENDEDOR]));
    }

    public function edit(User $usuario)
    {
        return $this->formulario($usuario);
    }

    public function store(Request $request)
    {
        $datos = $this->datos($request, new User);
        DB::transaction(function () use ($datos) {
            if (!empty($datos['almacen_id'])) {
                Almacenes::bloquearActivos([$datos['almacen_id']], 'almacen_id');
            }
            User::create($datos);
        }, 3);
        return to_route('admin.usuarios.index')->with('status', 'Usuario creado.');
    }

    public function update(Request $request, User $usuario, AccesoUsuarios $acceso)
    {
        $datos = $this->datos($request, $usuario);
        DB::transaction(function () use ($request, $usuario, $datos, $acceso) {
            if (!empty($datos['almacen_id']) && $datos['activo']) {
                Almacenes::bloquearActivos([$datos['almacen_id']], 'almacen_id');
            }
            $bloqueados = User::where(fn ($query) => $query->where('rol', User::ROLE_SUPER_ADMIN)
                ->orWhere('id', $usuario->id))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $bloqueados->get($request->user()->id);
            abort_unless($actor?->activo && $actor->isSuperAdmin(), 403);
            $usuario = $bloqueados->get($usuario->id) ?? abort(404);
            if ($request->user()->is($usuario) && (! $datos['activo'] || $datos['rol'] !== User::ROLE_SUPER_ADMIN)) {
                throw ValidationException::withMessages(['activo' => 'Tu cuenta debe conservar el acceso de superadministración.']);
            }
            $usuario->fill($datos);
            AccesoUsuarios::comprobarAdministradores($bloqueados);
            $esPropia = $request->user()->is($usuario);
            $acceso->actualizar($usuario, $esPropia ? $request->session()->getId() : null);
            if ($esPropia) {
                $request->user()->setRawAttributes($usuario->getAttributes(), true);
                $request->session()->put('control.version_acceso', $usuario->version_acceso);
                if ($usuario->wasChanged(['password', 'email'])) {
                    $request->session()->forget(['auth.password_confirmed_at', 'password_hash_web', 'password_hash_sanctum']);
                }
            }
        });
        return to_route('admin.usuarios.index')->with('status', 'Usuario actualizado.');
    }

    private function formulario(User $usuario)
    {
        return view('admin.usuarios.form', [
            'usuario' => $usuario,
            'almacenes' => Almacenes::where(fn ($query) => $query->activos()
                ->when($usuario->almacen_id, fn ($sedes) => $sedes->orWhere('id', $usuario->almacen_id)))
                ->orderBy('nombre')->get(),
            'roles' => User::roles(),
        ]);
    }

    private function datos(Request $request, User $usuario): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120', new NombrePersona],
            'email' => ['bail', 'required', 'email', 'max:255', Rule::unique('users')->ignore($usuario->id),
                function ($campo, $valor, $fallar) use ($request, $usuario) {
                    if ($usuario->email !== $valor || $request->boolean('activo')) {
                        AccesoUsuarios::validarCorreo($campo, $valor, $fallar);
                    }
                }],
            'rol' => ['required', Rule::in(array_keys(User::roles()))],
            'telefono' => ['nullable', 'string', 'max:255', new TelefonoContacto],
            'almacen_id' => ['nullable', Rule::exists('almacenes', 'id')->where(function ($query) use ($request, $usuario) {
                $query->where(fn ($sedes) => $sedes->whereNull('archivado_en')
                    ->when(!$request->boolean('activo') && $usuario->almacen_id,
                        fn ($permitidas) => $permitidas->orWhere('id', $usuario->almacen_id)));
            })],
            'activo' => 'required|boolean',
            'password' => [$usuario->exists ? 'nullable' : 'required', 'confirmed', Password::min(10), 'max:72'],
        ]);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        return $datos;
    }
}
