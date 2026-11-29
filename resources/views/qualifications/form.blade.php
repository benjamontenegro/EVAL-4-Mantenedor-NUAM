@extends('layouts.app')
@php($editing = (bool)$record)
@section('title', $editing ? 'Editar calificación' : 'Nueva calificación')
@section('content')
<div class="page-heading"><div><div class="eyebrow">{{ $editing ? 'EDICIÓN LOCAL' : 'NUEVO REGISTRO' }}</div><h1>{{ $editing ? 'Editar calificación' : 'Ingresar calificación' }}</h1><p>Completa los datos del evento y calcula o ingresa los factores antes de guardar.</p></div><a class="button secondary" href="{{ route('calificaciones.index') }}">Volver</a></div>
<form method="post" action="{{ route('calificaciones.preview') }}" class="stack-form">
    @csrf
    @if($editing)<input type="hidden" name="record_id" value="{{ $record->id }}"><input type="hidden" name="expected_version" value="{{ $record->version }}">@endif
    <section class="panel form-panel"><div class="panel-head"><div><h2>Datos de la calificación</h2><span class="muted">Los campos se validan nuevamente en el servidor.</span></div><span class="required-note">* Obligatorio</span></div>
        <div class="form-grid">
            <label>Ejercicio *<input name="qualification[exercise]" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required value="{{ old('qualification.exercise',$record?->exercise) }}"></label>
            <label>Mercado *<input name="qualification[market]" maxlength="3" required value="{{ old('qualification.market',$record?->market) }}"></label>
            <label class="span-2">Instrumento *<input name="qualification[instrument]" maxlength="50" required value="{{ old('qualification.instrument',$record?->instrument) }}"></label>
            <label>Secuencia del evento *<input name="qualification[event_sequence]" inputmode="numeric" maxlength="10" required value="{{ old('qualification.event_sequence',$record?->event_sequence) }}"><small>Debe ser mayor que 10.000 y tener hasta 10 dígitos.</small></label>
            <label>Fecha de pago *<input name="qualification[payment_date]" placeholder="DD-MM-AAAA" pattern="\d{2}-\d{2}-\d{4}" required value="{{ old('qualification.payment_date',$record?->payment_date?->format('d-m-Y')) }}"></label>
            <label>Número de dividendo<input name="qualification[dividend_number]" inputmode="numeric" value="{{ old('qualification.dividend_number',$record?->dividend_number ?? 0) }}"></label>
            <label>Tipo de sociedad<select name="qualification[society_type]"><option value="">No especificado</option><option value="A" @selected(old('qualification.society_type',$record?->society_type)==='A')>A · Abierta</option><option value="C" @selected(old('qualification.society_type',$record?->society_type)==='C')>C · Cerrada</option></select></label>
            <label>Valor histórico<input name="qualification[historical_value]" inputmode="decimal" value="{{ old('qualification.historical_value',$record?->historical_value) }}"></label>
            <label class="span-2">Descripción<input name="qualification[description]" maxlength="255" value="{{ old('qualification.description',$record?->description) }}"></label>
            <label>Factor de actualización<input name="qualification[update_factor]" inputmode="decimal" value="{{ old('qualification.update_factor',$record?->update_factor) }}"></label>
            <label class="check-field"><span>ISFUT</span><select name="qualification[isfut]"><option value="0" @selected(!old('qualification.isfut',$record?->isfut ?? false))>No</option><option value="1" @selected((bool)old('qualification.isfut',$record?->isfut ?? false))>Sí</option></select></label>
        </div>
    </section>
    <section class="panel form-panel"><div class="panel-head"><div><h2>Montos o factores</h2><span class="muted">Ingresa montos para calcular, o factores para cargarlos directamente.</span></div></div>
        <div class="mode-switch"><label><input type="radio" name="capture_mode" value="amount" @checked(old('capture_mode',$mode)==='amount')> Calcular desde montos</label><label><input type="radio" name="capture_mode" value="factor" @checked(old('capture_mode',$mode)==='factor')> Ingresar factores</label></div>
        <div class="factor-grid">
            @foreach($catalogue as $factor)
                @php($detail = $record?->details->firstWhere('factor_code',$factor->code))
                <div class="factor-cell"><label for="amount-{{ $factor->code }}">Código {{ $factor->code }}</label>
                    @if($factor->code <= 33)
                        <div class="amount-field"><input id="amount-{{ $factor->code }}" name="amounts[{{ $factor->code }}]" inputmode="decimal" placeholder="Monto" value="{{ old('amounts.'.$factor->code,$detail?->original_amount) }}"></div>
                    @else
                        <div class="amount-field"><small>Sin fórmula de monto en el HDU. Usa ingreso directo de factor.</small></div>
                    @endif
                    <div class="factor-field"><input id="factor-{{ $factor->code }}" name="factors[{{ $factor->code }}]" inputmode="decimal" placeholder="0,00000000" value="{{ old('factors.'.$factor->code,$detail?->factor_value) }}"></div>
                </div>
            @endforeach
        </div>
        <div class="form-help">La homologación contiene fórmulas desde montos para códigos 8–33. Los factores 34–37 se pueden ingresar directamente; el HDU no muestra fórmulas de montos para ellos. Fórmula: monto ÷ suma de montos 8–19, a 8 decimales. La validación de suma sigue provisional: las historias indican 8–16 y el flujo indica 8–19. Versión <code>calc-1</code>.</div>
    </section>
    <div class="form-footer"><a class="button secondary" href="{{ route('calificaciones.index') }}">Cancelar</a><button class="button primary" type="submit">Previsualizar y revisar</button></div>
</form>
@endsection
