<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenuModulosTest extends TestCase
{
    use RefreshDatabase;

    public static function accesos(): array
    {
        return [
            'vendedor' => [User::ROLE_VENDEDOR, ['ventas', 'inventario'], ['compras', 'seguimiento', 'administracion'],
                ['admin.ventas.index', 'admin.caja.index'], ['admin.ordenes.index', 'admin.espacio.index']],
            'comprador' => [User::ROLE_COMPRADOR, ['compras', 'inventario'], ['ventas', 'seguimiento', 'administracion'],
                ['admin.ordenes.index', 'admin.reposicion.index'], ['admin.ventas.index', 'admin.espacio.index']],
            'almacen' => [User::ROLE_BODEGUERO, ['inventario', 'compras'], ['ventas', 'seguimiento', 'administracion'],
                ['admin.espacio.index', 'admin.transferencias.index'], ['admin.ventas.index', 'admin.usuarios.index']],
            'despacho' => [User::ROLE_DESPACHADOR, ['inventario', 'compras'], ['ventas', 'seguimiento', 'administracion'],
                ['admin.transferencias.index', 'admin.reposicion.index'], ['admin.compras.index', 'admin.ordenes.index']],
            'auditor' => [User::ROLE_AUDITOR, ['seguimiento', 'ventas', 'compras'], ['administracion'],
                ['admin.auditoria.index', 'admin.ventas.index'], ['admin.ordenes.index', 'admin.espacio.index']],
            'gerente' => [User::ROLE_GERENTE, ['catalogos', 'inventario', 'compras', 'ventas', 'seguimiento'], ['administracion'],
                ['admin.espacio.index', 'admin.reportes.semanal'], ['admin.usuarios.index', 'admin.configuracion.index']],
            'superadministrador' => [User::ROLE_SUPER_ADMIN, ['catalogos', 'inventario', 'compras', 'ventas', 'seguimiento', 'administracion'], [],
                ['admin.usuarios.index', 'admin.configuracion.index'], []],
        ];
    }

    #[DataProvider('accesos')]
    public function test_el_menu_agrupa_solo_los_enlaces_autorizados(
        string $rol, array $grupos, array $gruposAusentes, array $rutas, array $rutasAusentes
    ): void {
        $this->actingAs(User::factory()->create(['rol' => $rol]));
        $respuesta = $this->get(route('admin.dashboard'))->assertOk();
        $menu = explode('</aside>', explode('id="logo-sidebar"', $respuesta->getContent(), 2)[1], 2)[0];

        foreach ($grupos as $grupo) {
            $this->assertStringContainsString('data-menu-grupo="'.$grupo.'"', $menu);
        }
        foreach ($gruposAusentes as $grupo) {
            $this->assertStringNotContainsString('data-menu-grupo="'.$grupo.'"', $menu);
        }
        foreach ($rutas as $ruta) {
            $this->assertStringContainsString('href="'.route($ruta).'"', $menu);
        }
        foreach ($rutasAusentes as $ruta) {
            $this->assertStringNotContainsString('href="'.route($ruta).'"', $menu);
        }
    }

    public function test_abre_el_grupo_actual_y_el_servidor_sigue_restringiendo_otras_rutas(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_VENDEDOR]));
        $respuesta = $this->get(route('admin.ventas.index'))->assertOk();
        $this->assertMatchesRegularExpression('~data-menu-grupo="ventas"\s+open\b~', $respuesta->getContent());
        $this->assertMatchesRegularExpression(
            '~href="'.preg_quote(route('admin.ventas.index'), '~').'"\s+aria-current="page"~',
            $respuesta->getContent(),
        );
        $this->getJson(route('admin.espacio.index'))->assertForbidden();
        $this->getJson(route('admin.configuracion.index'))->assertForbidden();
    }

    public static function rutasAgrupadas(): array
    {
        return [
            ['admin.productos.index', ['Catálogos', 'Productos']],
            ['admin.productos.create', ['Catálogos', 'Productos', 'Nuevo']],
            ['admin.espacio.index', ['Inventario y almacenes', 'Almacenes', 'Espacio y rotación']],
            ['admin.configuracion.modulos.index', ['Administración', 'Ajustes', 'Módulos']],
        ];
    }

    #[DataProvider('rutasAgrupadas')]
    public function test_la_ruta_de_navegacion_muestra_el_grupo_y_las_paginas_intermedias(string $ruta, array $paginas): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $respuesta = $this->get(route($ruta))->assertOk();

        $this->assertSame(1, preg_match('~<nav [^>]*aria-label="Ruta de navegación"[^>]*>(.*?)</nav>~s', $respuesta->getContent(), $nav));
        preg_match_all('~<(?:a|span)(?![^>]*aria-hidden)[^>]*>\s*([^<>]+?)\s*</(?:a|span)>~s', $nav[1], $etiquetas);

        $this->assertSame(['Inicio', ...$paginas], $etiquetas[1]);
        $this->assertStringContainsString('href="'.route('admin.dashboard').'"', $nav[1]);
        $this->assertStringContainsString('aria-current="page">'.end($paginas).'</span>', $nav[1]);
    }
}
