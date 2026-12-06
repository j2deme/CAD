<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Documentación operativa | Plataforma CAD</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .docs-header { background: rgb(27,57,106); color: white; }
        .docs-header-inner { max-width: 1280px; margin: auto; padding: .5rem 1rem; display: flex; align-items: center; gap: 1.5rem; min-height: 4rem; }
        .docs-header img { height: 48px; }
        .docs-header a { color: white; }
        .docs-header a:hover { text-decoration: underline; }
        .docs-heading { background: white; border-bottom: 1px solid #e5e7eb; padding: 1.5rem 1rem; }
        .docs-heading h1 { max-width: 1280px; margin: auto; font-size: 1.25rem; font-weight: 600; }
    </style>
</head>
<body class="font-sans antialiased bg-gray-100">
    <header class="docs-header">
        <nav class="docs-header-inner" aria-label="Navegación principal">
            <a href="{{ route('inicio') }}" aria-label="Ir al inicio">
                <img src="{{ asset('images/logo.png') }}" alt="Plataforma CAD">
            </a>
            <a href="{{ route('inicio') }}">Inicio</a>
            <span>Documentación operativa</span>
        </nav>
    </header>
    <div class="docs-heading"><h1>Documentación operativa</h1></div>
    <main>
        @yield('content')
    </main>
</body>
</html>
