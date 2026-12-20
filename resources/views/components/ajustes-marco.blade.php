<div class="grid min-w-0 items-start gap-4 lg:grid-cols-[13rem_minmax(0,1fr)] xl:gap-6">
    <aside class="min-w-0 lg:sticky lg:top-24" aria-label="Navegación de ajustes">
        <x-ajustes-navegacion />
    </aside>
    <div class="min-w-0">
        {{ $slot }}
    </div>
</div>
