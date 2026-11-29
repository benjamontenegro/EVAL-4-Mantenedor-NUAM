@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRACIÓN</div>
        <h1>Usuarios del corredor</h1>
        <p>Las cuentas se limitan al corredor de la sesión. No se crean administradores desde esta pantalla.</p>
    </div>
    <a class="button primary" href="{{ route('users.create') }}">＋ Crear usuario</a>
</div>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Perfil</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                @if($users->count() > 0)
                    @foreach($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role->name }}</td>
                        <td>
                            <span class="tag {{ $user->is_active ? 'tag-local' : 'tag-bolsa' }}">
                                {{ $user->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td>
                            @if($user->id !== auth()->id())
                                <form method="post" action="{{ route('users.toggle', $user->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="button small secondary" type="submit">
                                        {{ $user->is_active ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @else
                                Tu cuenta
                            @endif
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="5" class="empty-state">No hay usuarios.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $users->links() }}</div>
</section>
@endsection
