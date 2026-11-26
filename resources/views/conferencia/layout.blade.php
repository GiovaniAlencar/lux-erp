<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B0B0C">
    <title>@yield('titulo', 'Conferência') — LUX</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --lux-preto: #0B0B0C; --lux-ouro: #C9A24D; --lux-ouro-claro: #E7C878; --lux-creme: #FAF8F3; --lux-linha: #ECE7DC; }
        html, body { background: #F3F1EC; }
        body { font-size: 17px; -webkit-tap-highlight-color: transparent; padding-bottom: env(safe-area-inset-bottom); }
        .topo { background: var(--lux-preto); color: #fff; position: sticky; top: 0; z-index: 20; }
        .topo a, .topo button { color: var(--lux-ouro-claro); }
        .marca { color: var(--lux-ouro-claro); letter-spacing: .12em; font-weight: 800; font-size: .8rem; }
        .btn-lg { padding: .9rem 1.4rem; font-size: 1.1rem; border-radius: .9rem; }
        .user-select-none { -webkit-user-select: none; user-select: none; }
    </style>
    @yield('estilo')
</head>
<body>
    @yield('conteudo')
    @yield('scripts')
</body>
</html>
