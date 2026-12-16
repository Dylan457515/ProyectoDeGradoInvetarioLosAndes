<?php

use App\Models\User;
use App\Services\AccesoUsuarios;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('control.presencia', fn (User $user) =>
    $user->activo && AccesoUsuarios::correoAdmitido($user->email)
        ? ['identificador' => $user->getAuthIdentifierForBroadcasting()]
        : false);

Broadcast::channel('control.usuarios.{id}', fn (User $user, $id) =>
    $user->activo && AccesoUsuarios::correoAdmitido($user->email) && (string) $user->id === (string) $id);

Broadcast::channel('control.stock.{alcance}', fn (User $user, string $alcance) =>
    $user->activo && AccesoUsuarios::correoAdmitido($user->email) && ($alcance === 'todo'
        ? $user->limiteAlmacen() === null
        : ctype_digit($alcance) && $user->puedeOperarAlmacen((int) $alcance)));
