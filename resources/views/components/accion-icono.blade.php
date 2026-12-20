@props(['icono', 'etiqueta', 'href' => null, 'type' => 'button'])

@php($tag = $href ? 'a' : 'button')
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    aria-label="{{ $etiqueta }}" title="{{ $etiqueta }}"
    {{ $attributes->class(['inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2', 'text-blue-700 hover:bg-blue-50' => $icono === 'fa-pen-to-square', 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $icono !== 'fa-pen-to-square']) }}>
    <i class="fa-solid {{ $icono }}" aria-hidden="true"></i>
</{{ $tag }}>
