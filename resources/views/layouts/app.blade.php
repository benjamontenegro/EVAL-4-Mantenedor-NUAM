<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Calificaciones tributarias') · NUAM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('calificaciones.index') }}"><span class="brand-mark">N</span><span>NUAM <small>Mantenedor tributario</small></span></a>
    @auth
    <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" onclick="document.body.classList.toggle('nav-open');this.setAttribute('aria-expanded',document.body.classList.contains('nav-open'))">☰</button>
    <div class="account"><span>{{ auth()->user()->name }}</span><span class="role-pill">{{ auth()->user()->role->name }} · {{ auth()->user()->corridor->name }}</span>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Cerrar sesión</button></form></div>
    @endauth
</header>
@auth
<div class="app-shell">
    <aside class="sidebar" id="navigation">
        <div class="nav-label">OPERACIÓN</div>
        <a href="{{ route('calificaciones.index') }}" class="nav-item {{ request()->routeIs('calificaciones.*') ? 'active' : '' }}">⌕ <span>Calificaciones</span></a>
        @if(auth()->user()->hasRole('operator','admin'))
            <a href="{{ route('calificaciones.create') }}" class="nav-item">＋ <span>Nueva calificación</span></a>
            <a href="{{ route('imports.create') }}" class="nav-item {{ request()->routeIs('imports.*') ? 'active' : '' }}">⇧ <span>Carga CSV</span></a>
        @endif
        @if(auth()->user()->hasRole('admin'))
            <div class="nav-label nav-label-spaced">ADMINISTRACIÓN</div>
            <a href="{{ route('audit.index') }}" class="nav-item {{ request()->routeIs('audit.*') ? 'active' : '' }}">◷ <span>Auditoría</span></a>
            <a href="{{ route('users.index') }}" class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">♙ <span>Usuarios</span></a>
        @endif
        <div class="sidebar-foot">Ambiente de demostración<br><span>MariaDB · datos de ejemplo</span></div>
    </aside>
    <main class="main-content">
        @if(session('status'))<div class="alert success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert danger" role="alert"><strong>Revisa lo siguiente:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
@else
    <main class="auth-wrap">@yield('content')</main>
@endauth
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
