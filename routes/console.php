<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Services\Auditoria;
use App\Services\AvisosOperativos;
use App\Services\DemandaPredictorService;
use App\Services\HistorialPronosticos;
use App\Models\Almacenes;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('auditoria:sincronizar {--continuo}', function (Auditoria $auditoria) {
    do {
        try {
            $cantidad = $auditoria->sincronizar();
            if ($cantidad > 0 || ! $this->option('continuo')) {
                $this->info("Eventos entregados: {$cantidad}");
            }
        } catch (\Illuminate\Database\QueryException $error) {
            if (! $this->option('continuo')) {
                throw $error;
            }
            $this->warn('La entrega de auditoría está pendiente. Se reintentará automáticamente.');
            DB::purge('auditoria');
            sleep(5);
            continue;
        }
        if ($this->option('continuo') && $cantidad === 0) {
            sleep(2);
        }
    } while ($this->option('continuo') || $cantidad > 0);
})->purpose('Entrega eventos confirmados a la base externa de auditoría');

Artisan::command('control:demo', function () {
    if (! filter_var(config('control.demo'), FILTER_VALIDATE_BOOL)) {
        return;
    }
    DB::transaction(function () {
        if (DB::table('users')->exists()) {
            return;
        }
        DB::statement("SET @audit_origin = 'datos_demo'");
        try {
            $this->call('db:seed', ['--force' => true]);
        } finally {
            DB::statement('SET @audit_origin = NULL');
        }
    });
})->purpose('Carga una demostración ficticia en una instalación vacía');

Artisan::command('control:pronostico', function (
    DemandaPredictorService $predictor, HistorialPronosticos $historial, \App\Services\Modulos $modulos,
) {
    if (!$modulos->habilitado('pronostico')) {
        $this->info('El pronóstico está desactivado en Ajustes.');
        return;
    }
    $predictor->renovarPronostico(null);
    foreach (Almacenes::orderBy('id')->pluck('id') as $almacen) {
        $predictor->renovarPronostico((int) $almacen);
        $historial->guardar((int) $almacen, $predictor->pronosticoParaPanel((int) $almacen));
    }
    $historial->evaluar();
    $this->info('Pronósticos actualizados, registrados y evaluados.');
})->purpose('Precalcula el pronóstico que utiliza el panel');

Artisan::command('control:avisos', function (AvisosOperativos $avisos) {
    $this->info('Avisos emitidos: '.$avisos->generar());
})->purpose('Revisa stock, conteos, recepciones, accesos y entregas de auditoría');

Artisan::command('control:resumen-semanal', function (AvisosOperativos $avisos) {
    $this->info('Resúmenes emitidos: '.$avisos->resumenSemanal());
})->purpose('Entrega el resumen semanal a gerencia');

$hora = config('control.pronostico_hora');
Schedule::command('control:pronostico')
    ->dailyAt(preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', (string) $hora) ? $hora : '03:00')
    ->withoutOverlapping(120)->onOneServer()->runInBackground();
Schedule::command('control:avisos')->everyMinute()->withoutOverlapping(10)->onOneServer()->runInBackground();
Schedule::command('control:resumen-semanal')->mondays()->at('08:00')
    ->withoutOverlapping(10)->onOneServer()->runInBackground();
Schedule::command('sanctum:prune-expired --hours=168')->dailyAt('04:00')
    ->withoutOverlapping(30)->onOneServer()->runInBackground();
