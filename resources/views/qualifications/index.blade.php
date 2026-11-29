@extends('layouts.app')
@section('title','Calificaciones')
@section('content')
<div class="page-heading"><div><div class="eyebrow">GESTIÓN TRIBUTARIA</div><h1>Calificaciones</h1><p>Consulta la referencia de Bolsa y los registros locales de {{ auth()->user()->corridor->name }}.</p></div>
    @if(auth()->user()->hasRole('operator','admin'))<a class="button primary" href="{{ route('calificaciones.create') }}">＋ Nueva calificación</a>@endif
</div>
<section class="panel filter-panel"><form method="get" action="{{ route('calificaciones.index') }}" class="filters">
    <label>Mercado<input name="market" maxlength="3" value="{{ $filters['market'] ?? '' }}" placeholder="Ej. ABC"></label>
    <label>Origen<select name="origin"><option value="">Todos</option><option value="Local" @selected(($filters['origin'] ?? '') === 'Local')>Local</option><option value="Bolsa" @selected(($filters['origin'] ?? '') === 'Bolsa')>Bolsa</option></select></label>
    <label>Ejercicio<input name="exercise" inputmode="numeric" maxlength="4" value="{{ $filters['exercise'] ?? '' }}" placeholder="2026"></label>
    <div class="filter-actions"><button class="button primary" type="submit">Buscar</button><a class="button secondary" href="{{ route('calificaciones.index') }}">Limpiar</a></div>
</form></section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Resultados</h2><span class="muted">{{ $records->total() }} registro(s)</span></div><span class="status-chip">{{ auth()->user()->corridor->name }}</span></div>
    <div class="table-scroll"><table><thead><tr><th>Ejercicio</th><th>Mercado</th><th>Instrumento</th><th>Fecha</th><th>Secuencia</th><th>Origen</th><th>Fuente de ingreso</th><th></th></tr></thead><tbody>
    @forelse($records as $record)
        <tr><td>{{ $record->exercise }}</td><td>{{ $record->market }}</td><td><strong>{{ $record->instrument }}</strong><small class="table-sub">{{ $record->description }}</small></td><td>{{ $record->payment_date?->format('d-m-Y') }}</td><td>{{ number_format((float)$record->event_sequence,0,',','.') }}</td>
        <td><span class="tag {{ $record->origin === 'Local' ? 'tag-local' : 'tag-bolsa' }}">{{ $record->origin }}</span></td>
        <td>{{ $record->origin === 'Bolsa' ? 'Referencia' : ['manual'=>'Ingreso manual','csv_amount'=>'CSV por montos','csv_factor'=>'CSV por factores'][$record->input_source] }}</td>
        <td class="row-actions">@if($record->origin === 'Local')<a class="button small secondary" href="{{ route('calificaciones.show',$record->id) }}">Ver</a>@else<span class="tag tag-bolsa" title="La referencia de Bolsa es de solo lectura">Solo lectura</span>@endif
            @if($record->origin === 'Local' && auth()->user()->hasRole('operator','admin'))<a class="button small secondary" href="{{ route('calificaciones.edit',$record->id) }}">Editar</a>
                <form method="post" action="{{ route('calificaciones.destroy',$record->id) }}" onsubmit="return confirm('¿Eliminar el registro local? La referencia de Bolsa se mostrará nuevamente si existe.');">@csrf @method('DELETE')<input type="hidden" name="version" value="{{ $record->version }}"><button class="button small danger-button" type="submit">Eliminar</button></form>
            @endif
        </td></tr>
    @empty<tr><td colspan="8" class="empty-state">No hay registros para estos filtros.</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination-wrap">{{ $records->links() }}</div>
</section>
<p class="footnote">Los registros locales tienen prioridad sobre la referencia de Bolsa para la misma clave. La referencia de Bolsa es de solo lectura.</p>
@endsection
