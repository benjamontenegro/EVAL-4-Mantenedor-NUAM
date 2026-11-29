@extends('layouts.app')
@section('title','Revisar calificación')
@section('content')
<div class="page-heading"><div><div class="eyebrow">REVISIÓN PREVIA</div><h1>Revisa antes de guardar</h1><p>Los cambios todavía no están en la base de datos. El servidor volverá a validar la información al confirmar.</p></div><a class="button secondary" href="{{ $record ? route('calificaciones.edit',$record->id) : route('calificaciones.create') }}">Volver a editar</a></div>
<section class="panel summary-panel"><h2>Resumen</h2><div class="summary-grid"><span>Instrumento<strong>{{ $metadata['instrument'] }}</strong></span><span>Mercado<strong>{{ $metadata['market'] }}</strong></span><span>Ejercicio<strong>{{ $metadata['exercise'] }}</strong></span><span>Tipo sociedad<strong>{{ $metadata['society_type'] ?? '—' }}</strong></span><span>Dividendo<strong>{{ $metadata['dividend_number'] }}</strong></span><span>Fecha pago<strong>{{ \Carbon\Carbon::parse($metadata['payment_date'])->format('d-m-Y') }}</strong></span><span>Secuencia<strong>{{ number_format((float)$metadata['event_sequence'],0,',','.') }}</strong></span><span>Modo<strong>{{ $captureMode === 'amount' ? 'Montos' : 'Factores' }}</strong></span></div></section>
<form method="post" action="{{ route('calificaciones.store') }}" class="stack-form">
    @csrf<input type="hidden" name="capture_mode" value="{{ $captureMode }}">
    @if($record)<input type="hidden" name="record_id" value="{{ $record->id }}"><input type="hidden" name="expected_version" value="{{ $expectedVersion }}">@endif
    @foreach(['exercise','market','instrument','event_sequence','society_type','dividend_number','historical_value','description','isfut','update_factor'] as $field)<input type="hidden" name="qualification[{{ $field }}]" value="{{ $field==='isfut' ? (int)$metadata[$field] : ($metadata[$field] ?? '') }}">@endforeach
    <input type="hidden" name="qualification[payment_date]" value="{{ \Carbon\Carbon::parse($metadata['payment_date'])->format('d-m-Y') }}">
    <section class="panel table-panel"><div class="panel-head"><div><h2>Factores propuestos</h2><span class="muted">Escala 8 decimales · máximo individual 1</span></div><span class="status-chip">{{ count($details) }} factor(es)</span></div>
        <div class="table-scroll"><table><thead><tr><th>Código</th><th>Monto original</th><th>Factor decimal</th></tr></thead><tbody>
        @foreach($details as $code => $detail)<tr><td>{{ $code }}</td><td>{{ $detail['original_amount'] ?? '—' }}@if($captureMode === 'amount' && $detail['original_amount'] !== null)<input type="hidden" name="amounts[{{ $code }}]" value="{{ $detail['original_amount'] }}">@endif</td><td><input class="factor-review-input" name="details[{{ $code }}][factor_value]" value="{{ $detail['factor_value'] }}" inputmode="decimal" aria-label="Factor código {{ $code }}" @if($captureMode === 'amount') readonly @endif required></td></tr>@endforeach
        </tbody></table></div>
    </section>
    <div class="form-footer"><a class="button secondary" href="{{ $record ? route('calificaciones.edit',$record->id) : route('calificaciones.create') }}">Cancelar</a><button class="button primary" type="submit">Confirmar y guardar</button></div>
</form>
@endsection
