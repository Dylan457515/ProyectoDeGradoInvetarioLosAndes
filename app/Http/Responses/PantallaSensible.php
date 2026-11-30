<?php

namespace App\Http\Responses;

use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\Response;

class PantallaSensible
{
    public static function mostrar(View $pagina, ?string $nonce = null): Response
    {
        $scripts = $nonce === null ? "'none'" : "'nonce-{$nonce}'";

        return new Response($pagina->render(), 200, [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'text/html; charset=UTF-8',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; script-src {$scripts}; connect-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
        ]);
    }
}
