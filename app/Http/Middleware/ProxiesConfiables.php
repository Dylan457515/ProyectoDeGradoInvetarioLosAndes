<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

class ProxiesConfiables extends TrustProxies
{
    protected $headers = Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT;

    public function handle(Request $request, Closure $next)
    {
        $this->proxies = array_values(array_diff(config('control.proxies_confiables'), ['*', '**']));
        return parent::handle($request, $next);
    }
}
