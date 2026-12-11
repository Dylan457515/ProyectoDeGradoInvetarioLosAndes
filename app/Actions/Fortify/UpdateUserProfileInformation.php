<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\NombrePersona;
use App\Services\AccesoUsuarios;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = strtolower(trim($input['email']));
        }
        $cambioCorreo = ($input['email'] ?? null) !== strtolower($user->email);
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255', new NombrePersona],
            'email' => ['bail', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id),
                function ($campo, $valor, $fallar) use ($cambioCorreo) {
                    if (config('control.dominio_acceso') && $cambioCorreo) {
                        $fallar('Solicita el cambio de Gmail a un superadministrador.');
                    }
                }],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png', 'max:1024'],
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        DB::transaction(function () use ($user, $input) {
            $cuenta = User::lockForUpdate()->findOrFail($user->id);
            $cuenta->fill([
                'name' => $input['name'],
                'email' => config('control.dominio_acceso') ? $cuenta->email : $input['email'],
            ]);
            app(AccesoUsuarios::class)->actualizar($cuenta, session()->getId());
            session(['control.version_acceso' => (int) $cuenta->version_acceso]);
            $user->setRawAttributes($cuenta->getAttributes(), true);
        });
        if ($cambioCorreo && $user instanceof MustVerifyEmail) {
            $user->sendEmailVerificationNotification();
        }
    }
}
