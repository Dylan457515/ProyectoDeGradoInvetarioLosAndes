@php($rutaNavegacion = \App\Services\NavegacionModulos::agruparRuta($breadcrumbs, request()->route()?->getName(), request()->route('tipo')))

@if (count($rutaNavegacion))
    <nav class="min-w-0 flex-1" aria-label="Ruta de navegación">
        <ol class="flex flex-wrap items-center">
            @foreach ($rutaNavegacion as $item)
                <li class="text-sm leading-normal text-slate-700 flex items-center">
                    @if ($loop->last)
                        <span class="font-semibold text-slate-900" aria-current="page">{{ $item['name'] }}</span>
                    @elseif (isset($item['href']))
                        <a href="{{ $item['href'] }}" class="opacity-60 hover:opacity-100 transition">
                            {{ $item['name'] }}
                        </a>
                    @else
                        <span class="font-medium">{{ $item['name'] }}</span>
                    @endif
                    @unless ($loop->last)
                        <span class="mx-2 sm:mx-3 text-gray-400 font-bold text-sm" aria-hidden="true">/</span>
                    @endunless
                </li>
            @endforeach
        </ol>
    </nav>
@endif
