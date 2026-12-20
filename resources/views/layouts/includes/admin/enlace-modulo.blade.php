<li>
    <a href="{{ route($item['ruta']) }}" @if ($item['active']) aria-current="page" @endif
        class="panel-lateral-enlace flex min-h-10 items-center gap-2 rounded-lg px-2 py-2 text-sm">
        <span class="panel-lateral-icono inline-flex h-6 w-6 shrink-0 items-center justify-center">
            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
        </span>
        <span>{{ $item['name'] }}</span>
    </a>
</li>
