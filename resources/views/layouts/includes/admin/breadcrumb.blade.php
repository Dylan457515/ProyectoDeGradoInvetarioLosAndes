@if (count($breadcrumbs))


    <nav class="min-w-0 flex-1">
        <ol class="flex flex-wrap items-center">
            @foreach ($breadcrumbs as $index => $item)
                <li class="text-sm leading-normal text-slate-700 flex items-center">
                    @isset($item['href'])
                        <a href="{{ $item['href'] }}" class="opacity-60 hover:opacity-100 transition">
                            {{ $item['name'] }}
                        </a>
                    @else
                        <span class="font-medium">{{ $item['name'] }}</span>
                    @endisset
                    @if ($index < count($breadcrumbs) - 1)
                        {{-- Si no es el último elemento, muestra la barra de separación --}}
                        <span class="mx-2 sm:mx-3 text-gray-400 font-bold text-sm">/</span>
                    @endif
                </li>
            @endforeach
        </ol>
        @if (count($breadcrumbs) > 1)
            <h6 class="font-bold text-gray-800 text-sm sm:text-base mt-0.5 truncate">
                {{ end($breadcrumbs)['name'] }}
            </h6>
        @endif
    </nav>

@endif
