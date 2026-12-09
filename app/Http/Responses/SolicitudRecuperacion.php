<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

class SolicitudRecuperacion implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function toResponse($request)
    {
        $mensaje = 'Si la dirección corresponde a una cuenta habilitada, recibirás un enlace para cambiar la contraseña.';

        return $request->wantsJson()
            ? response()->json(['message' => $mensaje])
            : redirect()->route('password.request')->with('status', $mensaje);
    }
}
