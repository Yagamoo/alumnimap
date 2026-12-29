<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif AlumniMap Amikom</title>
    <meta name="description" content="Direktori dan peta digital usaha milik alumni Universitas AMIKOM Yogyakarta.">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-white font-sans text-slate-700 antialiased">
    @include('partials.navbar')
    @include('partials.flash')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
</body>
</html>
