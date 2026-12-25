@props([
    'title' => 'BERANDA',
    'pageClass' => 'homepage',
])

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>HIMATIF | {{ $title }}</title>
    @stack('meta')

    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-16x16.png') }}" sizes="16x16" />

    @vite(['resources/css/frontpage.css', 'resources/js/frontpage.js'])
    @stack('styles')
</head>

<body class="{{ $pageClass }} text-black">
    {{ $splash ?? '' }}

    <x-frontpage.navbar />

    {{ $slot }}

    <x-frontpage.footer />

    @stack('scripts')
</body>

</html>
