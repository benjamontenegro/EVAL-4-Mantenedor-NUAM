@extends('layouts.app')
@section('title','Crear usuario')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRACIÓN</div><h1>Crear usuario</h1><p>El usuario quedará asociado a tu corredor.</p></div><a class="button secondary" href="{{ route('users.index') }}">Volver</a></div>
<section class="panel form-panel narrow-panel"><form method="post" action="{{ route('users.store') }}" class="stack-form">@csrf
    <label>Nombre<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
    <label>Correo<input name="email" type="email" value="{{ old('email') }}" maxlength="255" required></label>
    <label>Perfil<select name="role_id" required>@foreach($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id')==$role->id)>{{ $role->name }}</option>@endforeach</select></label>
    <label>Contraseña inicial<input name="password" type="password" minlength="12" required><small>Mínimo 12 caracteres. Entrega la contraseña por un canal seguro.</small></label>
    <label>Repite contraseña<input name="password_confirmation" type="password" minlength="12" required></label>
    <div class="form-footer"><a class="button secondary" href="{{ route('users.index') }}">Cancelar</a><button class="button primary" type="submit">Crear cuenta</button></div>
</form></section>
@endsection
