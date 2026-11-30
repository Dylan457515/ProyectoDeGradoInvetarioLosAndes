@php
    $marca = app(\App\Services\Marca::class);
    $empresa = $marca->datos()['empresa'];
@endphp

<div {{ $attributes->class('flex items-center gap-3') }}>
    @if ($marca->visible('panel'))
        <img src="{{ route('marca.logo', absolute: false) }}" alt="Logo de {{ $empresa }}"
            width="48" height="48" class="h-12 w-12 shrink-0 rounded-lg border border-slate-200 bg-white">
    @endif
    <span class="min-w-0 break-words text-sm font-semibold text-slate-700">{{ $empresa }}</span>
</div>
