@props(['titulo'])

@php
    $marca = app(\App\Services\Marca::class);
    $identidad = $marca->datos();
@endphp

<x-guest-layout>
    <main class="grid min-h-screen bg-white lg:grid-cols-[minmax(0,1fr)_minmax(440px,0.85fr)]">
        <section aria-label="Identidad del sistema" class="relative flex items-center overflow-hidden bg-slate-950 px-7 py-10 text-white sm:px-12 lg:px-16"
            style="background-image: linear-gradient(135deg, #0f172a 36%, {{ $identidad['color'] }} 170%)">
            <div class="w-full max-w-lg">
                @if ($marca->visible('login'))
                    <img src="{{ route('marca.logo') }}" alt="Logo de {{ $identidad['empresa'] }}" width="112" height="112"
                        class="mb-6 h-20 w-20 rounded-xl bg-white sm:h-28 sm:w-28">
                @endif
                <p class="mb-2 text-base font-medium text-slate-300">{{ $identidad['empresa'] }}</p>
                <p class="break-words text-4xl font-semibold tracking-tight sm:text-6xl">{{ $identidad['nombre'] }}</p>
                @if ($identidad['lema'])
                    <p class="mt-4 max-w-md text-lg leading-relaxed text-slate-200">{{ $identidad['lema'] }}</p>
                @endif
            </div>
        </section>
        <section aria-labelledby="titulo-acceso" class="flex items-center px-7 py-12 sm:px-12">
            <div class="mx-auto w-full max-w-md">
                <h1 id="titulo-acceso" class="mb-6 text-3xl font-semibold tracking-tight text-slate-900">{{ $titulo }}</h1>
                {{ $slot }}
            </div>
        </section>
    </main>
</x-guest-layout>
