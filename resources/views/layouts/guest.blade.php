<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk') &middot; Inventorimakasih</title>
    <link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10 text-slate-800 antialiased">
    <main class="w-full max-w-md">
        @yield('content')
    </main>

    <script src="{{ asset('assets/js/script.js') }}"></script>
</body>
</html>
