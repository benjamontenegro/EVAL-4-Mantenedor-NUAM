@extends('layouts.app')
@section('title','Ingresar')
@section('content')
<section class="login-card">
    <div class="login-brand">NUAM <span>·</span> Proyecto integrado</div>
    <h1>Ingresa a tu mantenedor</h1>
    <p class="muted">Usa tu cuenta habilitada por la administración de tu corredor.</p>
    @if(session('status'))<p class="alert success" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<div class="alert danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="post" action="{{ route('login.store') }}" class="stack-form">
        @csrf
        <label>Correo electrónico<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus></label>
        <label>Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
        <label class="check-line"><input type="checkbox" name="remember" value="1"> Mantener sesión iniciada</label>
        <button class="button primary full" type="submit">Ingresar</button>
    </form>
    <p class="login-foot">Los permisos y datos se limitan al corredor asociado a tu cuenta.</p>
</section>
@endsection
