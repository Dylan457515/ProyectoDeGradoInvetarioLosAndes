<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Facades\Gate;
use Laravel\Pulse\Livewire\Card;

class RendimientoResumen extends Card
{
    public function render(): Renderable
    {
        Gate::authorize('ver-rendimiento');

        [$totales] = $this->remember(fn () => $this->aggregateTotal(
            ['user_request', 'slow_request', 'exception'], 'count',
        ));

        return view('livewire.admin.rendimiento-resumen', [
            'solicitudes' => $totales['user_request'] ?? 0,
            'solicitudesLentas' => $totales['slow_request'] ?? 0,
            'excepciones' => $totales['exception'] ?? 0,
        ]);
    }
}
