<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\AccesoUsuarios;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and update the user's password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $this->passwordRules(),
        ], [
            'current_password.current_password' => __('The provided password does not match your current password.'),
        ])->validateWithBag('updatePassword');

        DB::transaction(function () use ($user, $input) {
            $cuenta = User::lockForUpdate()->findOrFail($user->id);
            if (!Hash::check($input['current_password'], $cuenta->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual cambió.'])
                    ->errorBag('updatePassword');
            }
            $cuenta->fill(['password' => $input['password']]);
            app(AccesoUsuarios::class)->actualizar($cuenta, session()->getId());
            session()->put('control.version_acceso', $cuenta->version_acceso);
            session()->forget(['auth.password_confirmed_at', 'password_hash_web', 'password_hash_sanctum']);
            $user->setRawAttributes($cuenta->getAttributes(), true);
        });
    }
}
