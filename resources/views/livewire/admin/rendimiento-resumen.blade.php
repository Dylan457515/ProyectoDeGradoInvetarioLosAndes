<x-pulse::card :cols="$cols">
    <x-pulse::card-header name="Resumen de rendimiento" />
    <div wire:poll.15s>
        <dl class="mt-4 grid grid-cols-1 gap-4 @lg:grid-cols-2 @3xl:grid-cols-3">
            <div>
                <dt class="text-sm">Solicitudes de usuarios</dt>
                <dd class="text-2xl font-semibold">{{ number_format($solicitudes, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-sm">Solicitudes lentas</dt>
                <dd class="text-2xl font-semibold">{{ number_format($solicitudesLentas, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-sm">Excepciones registradas</dt>
                <dd class="text-2xl font-semibold">{{ number_format($excepciones, 0, ',', '.') }}</dd>
            </div>
        </dl>
        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Los valores corresponden al período seleccionado. El detalle de lentitud solo incluye eventos que superaron el umbral de Pulse.</p>
    </div>
</x-pulse::card>
