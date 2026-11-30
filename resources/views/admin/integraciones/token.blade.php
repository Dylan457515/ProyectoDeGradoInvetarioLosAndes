<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Token creado | Control</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-slate-100 text-slate-900">
    <main class="mx-auto max-w-xl p-6">
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-semibold">Token creado</h1>
            <p>Copia el token y guárdalo en el dispositivo que lo usará. Esta es la única vez que se muestra.</p>
            <label class="block text-sm font-semibold">Token de acceso
                <input readonly autocomplete="off" spellcheck="false" value="{{ $clave }}" class="mt-1 w-full rounded-md border-slate-300 font-mono text-sm">
            </label>
            <a href="{{ route('admin.integraciones.index') }}" class="inline-block rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Volver a Integraciones API</a>
        </section>
    </main>
</body>
</html>
