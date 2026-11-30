@props([
    'tittle' => config('app.name', 'Laravel'),
    'breadcrumbs' => [],
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $tittle }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />



    {{-- Fontawesome --}}
    <script src="https://kit.fontawesome.com/d80e84c47b.js" crossorigin="anonymous"></script>


    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- wireui --}}

    <wireui:scripts />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles -->
    @livewireStyles

    @stack('css')
</head>

<body class="font-sans antialiased bg-gray-50 overflow-x-hidden min-h-screen">


    @include('layouts.includes.admin.navigation')
    @include('layouts.includes.admin.sidebar')



    <div class="p-3 sm:p-5 sm:ml-64 min-w-0 max-w-full overflow-x-hidden min-h-screen">

        <div class="mt-14 mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">

            @include('layouts.includes.admin.breadcrumb')

            @isset($action)
                <div class="flex-shrink-0">
                    {{ $action }}
                </div>
            @endisset
        </div>

        <main class="w-full max-w-full min-w-0">
            {{ $slot }}
        </main>

    </div>


    @stack('modals')

    @livewireScripts

    <script src="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.js"></script>

    @if (session('swal'))
        <script>
            Swal.fire(@json(session('swal')));
        </script>
    @endif

    @stack('js')


</body>

</html>
