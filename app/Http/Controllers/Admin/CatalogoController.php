<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

abstract class CatalogoController extends Controller
{
    protected function eliminarRegistro(Model $registro): bool
    {
        try {
            $registro->delete();
        } catch (QueryException $error) {
            [$estado, $codigo, $detalle] = array_pad($error->errorInfo ?? [], 3, null);
            $registroVinculado = $estado === '23000' && (
                (int) $codigo === 1451
                || ((int) $codigo === 19 && str_contains((string) $detalle, 'FOREIGN KEY constraint failed'))
            );

            if (!$registroVinculado) {
                throw $error;
            }

            session()->flash('swal', [
                'icon' => 'error',
                'title' => '¡No se puede eliminar!',
                'text' => 'Este registro está vinculado a otros datos del sistema.',
            ]);

            return false;
        }

        return true;
    }
}
