@extends('layouts.app')
@section('title','Auditoría')
@section('content')
<div class="page-heading"><div><div class="eyebrow">CONTROL Y TRAZABILIDAD</div><h1>Auditoría</h1><p>Eventos del corredor actual. El historial es de solo lectura desde la aplicación.</p></div><span class="status-chip">{{ auth()->user()->corridor->name }}</span></div>
<section class="panel table-panel"><div class="table-scroll"><table><thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Registro</th><th>Origen</th><th>Cambios</th></tr></thead><tbody>
@forelse($events as $event)<tr><td>{{ $event->created_at->format('d-m-Y H:i:s') }}</td><td>{{ $event->user->name }}</td><td><span class="tag tag-local">{{ ucfirst($event->action) }}</span></td><td>{{ $event->entity_type }} #{{ $event->entity_id ?? '—' }}</td><td>{{ ['manual'=>'Manual','csv_amount'=>'CSV por montos','csv_factor'=>'CSV por factores','system'=>'Sistema'][$event->source] }}@if($event->batch)<small class="table-sub">Lote {{ $event->batch->batch_uuid }}</small>@endif</td><td><details class="audit-details"><summary>Ver instantánea</summary><div><strong>Antes</strong><pre>{{ $event->before_data ? json_encode($event->before_data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) : '—' }}</pre><strong>Después</strong><pre>{{ $event->after_data ? json_encode($event->after_data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) : '—' }}</pre></div></details></td></tr>
@empty<tr><td colspan="6" class="empty-state">Todavía no hay eventos de auditoría.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $events->links() }}</div></section>
@endsection
