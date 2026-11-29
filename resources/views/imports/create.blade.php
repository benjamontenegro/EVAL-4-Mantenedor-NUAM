@extends('layouts.app')
@section('title','Carga CSV')
@section('content')
<div class="page-heading"><div><div class="eyebrow">CARGA MASIVA</div><h1>Importar archivo CSV</h1><p>Previsualiza todas las filas. Si una fila tiene errores, no se confirma ninguna fila del lote.</p></div></div>
<section class="panel form-panel"><div class="panel-head"><div><h2>1 · Elige el tipo y revisa el formato</h2><span class="muted">Una fila representa una calificación completa; separador punto y coma o coma.</span></div></div>
    <div class="template-links"><a class="button secondary" href="{{ route('imports.template',['type'=>'amount']) }}">Descargar plantilla por montos</a><a class="button secondary" href="{{ route('imports.template',['type'=>'factor']) }}">Descargar plantilla por factores</a></div>
    <p class="form-help">La plantilla incluye el tipo de sociedad A/C y los metadatos definidos en el HDU. Por montos, usa monto_08 a monto_33, los únicos con fórmula visible; por factores, usa factor_08 a factor_37. Fecha DD-MM-AAAA. Número de dividendo vacío se guarda como 0.</p>
</section>
<section class="panel form-panel"><div class="panel-head"><div><h2>2 · Previsualizar el archivo</h2><span class="muted">Máximo 10 MB y 1.000 filas por lote.</span></div></div>
    <form method="post" action="{{ route('imports.upload') }}" enctype="multipart/form-data" class="stack-form narrow-form">@csrf
        <label>Tipo de archivo<select name="load_type" required><option value="amount">Montos → calcular factores</option><option value="factor">Factores → validar valores</option></select></label>
        <label>Archivo CSV<input type="file" name="file" accept=".csv,.txt,text/csv" required><small>El archivo se conserva en almacenamiento privado para trazabilidad.</small></label>
        <div><button class="button primary" type="submit">Previsualizar y validar</button></div>
    </form>
</section>
@endsection
