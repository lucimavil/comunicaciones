@extends('layouts.app')
@section('title','Resultados de encuesta')
@section('content')
@include('encuestas.estilos')
<div class="eq-wrap mx-auto" style="max-width:1200px">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div><small class="text-primary fw-bold">ANÁLISIS DE ENCUESTA</small><h4 class="mt-2">Resultados de la encuesta</h4><p class="text-secondary mb-0">{{ $encuesta->nombre }} @if($vinculada) · Tipo {{ $encuesta->id_externo }} @endif</p></div>
        <a class="btn btn-light border" href="{{ route('encuestas.show',$encuesta) }}">← Volver al detalle</a>
    </div>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form class="eq-card mb-3" method="GET" action="{{ route('encuestas.resultados',$encuesta) }}">
        <input type="hidden" name="vista" value="{{ $vista }}">
        <label class="form-label">Período <small class="text-secondary">(sin fechas: todo el historial)</small></label>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <input aria-label="Desde" class="form-control flex-fill" style="width:auto" type="date" name="desde" value="{{ $desde }}">
            <input aria-label="Hasta" class="form-control flex-fill" style="width:auto" type="date" name="hasta" value="{{ $hasta }}">
            <button class="btn btn-primary">Aplicar</button>
            <a class="btn btn-light border" href="{{ route('encuestas.resultados',[$encuesta,'vista'=>$vista,'desde'=>now()->subDays(6)->toDateString(),'hasta'=>now()->toDateString()]) }}">Últimos 7 días</a>
            <a class="btn btn-light border" href="{{ route('encuestas.resultados',[$encuesta,'vista'=>$vista,'desde'=>now()->subDays(29)->toDateString(),'hasta'=>now()->toDateString()]) }}">Últimos 30 días</a>
            <a class="btn btn-light border" href="{{ route('encuestas.resultados',[$encuesta,'vista'=>$vista]) }}">Todo el historial</a>
        </div>
    </form>
    @if(!$vinculada)
        <div class="alert alert-info">Esta encuesta todavía no está vinculada a un tipo de encuesta de mensajería. Los resultados se habilitarán cuando se confirme su identificador externo.</div>
    @endif

    @php $parametros = array_filter(['encuesta'=>$encuesta->id,'desde'=>$desde,'hasta'=>$hasta]); @endphp
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ $vista==='resultados'?'active':'' }}" href="{{ route('encuestas.resultados',$parametros+['vista'=>'resultados']) }}">Resultados</a></li>
        <li class="nav-item"><a class="nav-link {{ $vista==='seguimiento'?'active':'' }}" href="{{ route('encuestas.resultados',$parametros+['vista'=>'seguimiento']) }}">Seguimiento individual</a></li>
    </ul>

    @if($vista==='resultados')
        @if($vinculada && $resumen===null)
            <div class="alert {{ $sinDatos?'alert-info':'alert-warning' }}">{{ $sinDatos?'No hay resumen para este tipo en el período seleccionado.':'No se pudieron obtener las estadísticas de esta encuesta. Intentá nuevamente.' }}</div>
        @endif
        @include('encuestas.indicadores', ['indicadores'=>[
            'Total de encuestas'=>['TOTAL','#2075d8'],
            'Generadas'=>['GENERADAS','#39a5dc'],
            'Iniciadas'=>['INICIADAS','#7055c8'],
            'Rechazadas'=>['RECHAZADAS','#ef9759'],
            'Finalizadas'=>['FINALIZADAS','#209d75'],
            'Tasa de finalización'=>['TASA_FINALIZACION','#169eaa'],
        ]])
        @if(isset($resumen['ERRORES']) || isset($resumen['SIN_TELEFONO']))
            <div class="eq-card mb-3 d-flex flex-wrap gap-4"><span>Errores: <strong>{{ $resumen['ERRORES'] ?? '—' }}</strong></span><span>Sin teléfono: <strong>{{ $resumen['SIN_TELEFONO'] ?? '—' }}</strong></span></div>
        @endif
        <h5>Resultados por pregunta</h5>
        <p class="small text-secondary">La API disponible informa estados y progreso, pero no devuelve respuestas ni comentarios por pregunta. Los resultados individuales de cada pregunta están pendientes de ese endpoint.</p>
        @foreach($encuesta->preguntas as $p)
            <div class="eq-card mb-3">
                @include('encuestas.pregunta_info',['numero'=>$loop->iteration])
                <p class="small text-secondary mt-3 mb-0">Sin datos de respuestas disponibles.</p>
            </div>
        @endforeach
    @else
        <div class="eq-card mb-3">
            <h6>Seguimiento individual</h6>
            <p class="small text-secondary">Cada fila representa una encuesta enviada. Por privacidad, se muestra el identificador de encuesta y el progreso, sin los datos identificatorios del paciente.</p>
            @if($vinculada && $detalle===null)
                <div class="alert alert-warning mb-0">No se pudo obtener el seguimiento. Intentá actualizar más tarde.</div>
            @elseif($detalle!==null)
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>ID encuesta</th><th>Estado</th><th>Generación</th><th>Inicio</th><th>Finalización</th><th>Rechazo</th><th>Pregunta actual</th></tr></thead>
                        <tbody>
                        @forelse($detalle as $registro)
                            @php
                                $clase = match($registro['ESTADO']) {
                                    'FINALIZADA'=>'bg-success', 'INICIADA'=>'text-bg-primary',
                                    'GENERADA'=>'text-bg-info','RECHAZADA'=>'text-bg-warning',
                                    'ERROR','ERRORES'=>'bg-danger',default=>'bg-secondary',
                                };
                            @endphp
                            <tr>
                                <td>{{ $registro['ENCUESTA_ID'] }}</td>
                                <td><span class="badge {{ $clase }}">{{ $registro['ESTADO'] ?? 'No informado' }}</span></td>
                                @foreach(['FECHA_GENERACION','FECHA_INICIO','FECHA_FIN','FECHA_RECHAZO'] as $campo)
                                    <td>{{ $registro[$campo] ?? '—' }}</td>
                                @endforeach
                                <td>{{ $registro['PREGUNTA_ACTUAL'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-secondary py-4">{{ $detalle->total() ? 'No hay registros en esta página.' : 'No se encontraron encuestas individuales en el período.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-secondary">{{ $detalle->total() }} registros</small>{{ $detalle->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
