@props(['title' => null, 'aktif' => null, 'wash' => true])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}AlumniMap Amikom</title>
    <meta name="description" content="Direktori dan peta digital usaha milik alumni Universitas AMIKOM Yogyakarta.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col {{ $wash ? 'page-wash' : '' }}">
    <x-navbar :aktif="$aktif" />
    <main class="flex-1">{{ $slot }}</main>
    <x-footer />
</body>
</html>
