@extends('layouts.app')
@section('title','Encuestas')
@section('content')
@include('encuestas.estilos')
<div class="eq-wrap">
<div class="eq-hero mb-3"><span class="badge bg-white text-primary mb-2">Encuestas</span><h3>Bienvenido al módulo de Encuestas</h3><p class="mb-0">Creá encuestas y seguí los resultados desde un único tablero.</p></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="mb-0">Tablero de control</h5><a class="btn btn-primary" href="{{ route('encuestas.create') }}">+ Nueva encuesta</a></div>
<form class="eq-card mb-3" method="GET" action="{{ route('encuestas.index') }}">
    @foreach(['estado','sector_id','titulo','desde','hasta'] as $campo)
        @if(isset($filters[$campo]))<input type="hidden" name="{{ $campo }}" value="{{ $filters[$campo] }}">@endif
    @endforeach
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <div class="flex-grow-1"><h6 class="mb-1">Período de estadísticas</h6><small class="text-secondary">Datos institucionales de mensajería. Sin fechas: todo el historial.</small></div>
        <div><label for="stats-desde" class="form-label small mb-1">Desde</label><input id="stats-desde" type="date" class="form-control" name="stats_desde" value="{{ $statsDesde }}"></div>
        <div><label for="stats-hasta" class="form-label small mb-1">Hasta</label><input id="stats-hasta" type="date" class="form-control" name="stats_hasta" value="{{ $statsHasta }}"></div>
        <button class="btn btn-primary">Aplicar</button>
        <a class="btn btn-light border" href="{{ route('encuestas.index', \Illuminate\Support\Arr::only($filters,['estado','sector_id','titulo','desde','hasta'])) }}">Todo el historial</a>
    </div>
</form>
@if($resumen === null)
    <div class="alert alert-warning">No se pudieron obtener las estadísticas generales de mensajería. Intentá actualizar más tarde.</div>
@endif
@include('encuestas.indicadores', ['indicadores'=>[
    'Total de encuestas'=>['TOTAL','#2075d8'],
    'Generadas'=>['GENERADAS','#39a5dc'],
    'Finalizadas'=>['FINALIZADAS','#209d75'],
    'Tasa de finalización'=>['TASA_FINALIZACION','#169eaa'],
]])
@php
    $estados = [
        'GENERADAS'=>['Generadas','#39a5dc'], 'INICIADAS'=>['Iniciadas','#7055c8'],
        'FINALIZADAS'=>['Finalizadas','#209d75'], 'RECHAZADAS'=>['Rechazadas','#ef9759'],
        'ERRORES'=>['Errores','#df4658'], 'SIN_TELEFONO'=>['Sin teléfono','#8395a6'],
    ];
    $total = $resumen['TOTAL'] ?? null;
    $suma = $resumen ? array_sum(array_map(fn($campo) => $resumen[$campo], array_keys($estados))) : null;
    $segmentos = [];
    $acumulado = 0;
    if ($total > 0 && $suma === $total) {
        foreach ($estados as $campo => [$label,$color]) {
            $fin = $acumulado + $resumen[$campo] / $total * 100;
            $segmentos[] = $color . ' ' . $acumulado . '% ' . $fin . '%';
            $acumulado = $fin;
        }
    }
@endphp
<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="eq-card h-100">
        <h6>Distribución por estado</h6>
        <div class="d-flex flex-wrap align-items-center justify-content-center gap-4 py-4">
            <div class="eq-donut-live" style="background:{{ count($segmentos) ? 'conic-gradient('.implode(',',$segmentos).')' : '#e7edf3' }}">
                <div><strong class="fs-4">{{ $total ?? '—' }}</strong><small>total</small></div>
            </div>
            <div class="row g-2" style="max-width:300px">
                @foreach($estados as $campo=>[$label,$color])
                    <div class="col-6 small"><span class="eq-dot" style="background:{{ $color }}"></span>{{ $label }}</div>
                @endforeach
            </div>
        </div>
        @if($resumen === null)<p class="text-center small text-secondary mb-0">Datos no disponibles.</p>
        @elseif($total === 0)<p class="text-center small text-secondary mb-0">Sin encuestas en el período.</p>
        @elseif($suma !== $total)<p class="text-center small text-secondary mb-0">Los recuentos por estado no coinciden con el total informado. Consultá el resumen rápido.</p>@endif
    </div></div>
    <div class="col-lg-4"><div class="eq-card h-100">
        <h6>Resumen rápido</h6>
        @foreach($estados as $campo=>[$label,$color])
            <div class="d-flex justify-content-between border-bottom py-2"><span><span class="eq-dot" style="background:{{ $color }}"></span>{{ $label }}</span><strong>{{ $resumen[$campo] ?? '—' }}</strong></div>
        @endforeach
    </div></div>
</div>

<div class="eq-card mb-4">
    <h6>Estadísticas por tipo de encuesta</h6>
    @if($resumenTipos === null)
        <div class="alert alert-warning mb-0">No se pudo consultar el resumen por tipo de encuesta.</div>
    @else
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Tipo ID</th><th>Encuesta</th><th>Sector</th><th>Estado remoto</th><th>Total</th><th>Generadas</th><th>Iniciadas</th><th>Finalizadas</th><th>Rechazadas</th><th>Finalización</th><th>Acciones</th></tr></thead>
            <tbody>
            @forelse($resumenTipos as $tipo)
                <tr>
                    <td>{{ $tipo['TIPO_ID'] }}</td><td>{{ $tipo['ENCUESTA'] ?? 'Sin nombre' }}</td><td>{{ $tipo['SECTOR'] ?? 'Sin asignar' }}</td>
                    <td><span class="badge {{ $tipo['ACTIVO']==='S'?'bg-success':'bg-secondary' }}">{{ $tipo['ACTIVO']==='S'?'Activa':($tipo['ACTIVO']==='N'?'Inactiva':'No informado') }}</span></td>
                    @foreach(['TOTAL','GENERADAS','INICIADAS','FINALIZADAS','RECHAZADAS'] as $campo)<td>{{ $tipo[$campo] }}</td>@endforeach
                    <td>{{ number_format($tipo['TASA_FINALIZACION'],2,',','.') }}%</td>
                    <td>
                        @if(($local = $vinculadas->get($tipo['TIPO_ID'])) && $totalesHistoricos->get($tipo['TIPO_ID'], 0) > 0)
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('encuestas.resultados',array_filter(['encuesta'=>$local->id,'desde'=>$statsDesde,'hasta'=>$statsHasta])) }}">Ver resultados</a>
                        @else
                            <small class="text-secondary">Sin resultados disponibles</small>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-secondary py-4">Sin tipos de encuesta en el período.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    @endif
</div>
<div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Mis encuestas <span class="badge text-bg-light border">{{ $activas }} activas</span></h5><div><button type="button" class="btn btn-light border" onclick="document.getElementById('eq-filtros').hidden=!document.getElementById('eq-filtros').hidden"><i class="bi bi-sliders"></i> Filtrar</button></div></div>
<form id="eq-filtros" class="eq-card mb-3" method="GET" action="{{ route('encuestas.index') }}" @if(!array_filter(array_intersect_key($filters, array_flip(['estado','sector_id','titulo','desde','hasta']))) && !$errors->any()) hidden @endif>
    <input type="hidden" name="stats_desde" value="{{ $statsDesde }}">
    <input type="hidden" name="stats_hasta" value="{{ $statsHasta }}">
    <div class="row g-2 align-items-end"><div class="col-md-2"><label class="form-label">Estado</label><select class="form-select" name="estado"><option value="">Todos</option><option value="activa" @selected(request('estado')==='activa')>Activa</option><option value="inactiva" @selected(request('estado')==='inactiva')>Inactiva</option></select></div><div class="col-md-2"><label class="form-label">Sector</label><select class="form-select" name="sector_id"><option value="">Todos</option>@foreach($sectores as $sector)<option value="{{ $sector->id }}" @selected((string)request('sector_id')===(string)$sector->id)>{{ $sector->nombre }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label">Buscar por título</label><input class="form-control" name="titulo" value="{{ request('titulo') }}" placeholder="Ej.: Experiencia del paciente"></div><div class="col-md-2"><label class="form-label">Creada desde</label><input type="date" class="form-control" name="desde" value="{{ request('desde') }}"></div><div class="col-md-2"><label class="form-label">Creada hasta</label><input type="date" class="form-control" name="hasta" value="{{ request('hasta') }}"></div><div class="col-md-2"><button class="btn btn-primary w-100">Aplicar filtros</button><a class="small" href="{{ route('encuestas.index',array_filter(['stats_desde'=>$statsDesde,'stats_hasta'=>$statsHasta])) }}">Limpiar</a></div></div></form>
<div class="eq-card"><div class="d-flex justify-content-between align-items-center mb-3"><h6>Encuestas</h6><a class="btn btn-light border" href="{{ route('encuestas.index',array_filter(['stats_desde'=>$statsDesde,'stats_hasta'=>$statsHasta])) }}">Ver todas</a></div><div class="table-responsive"><table class="table"><thead><tr><th>ID</th><th>Encuesta</th><th>Sector</th><th>Preguntas</th><th>Fecha creación</th><th>Estado</th><th>Creado por</th><th>Acciones</th></tr></thead><tbody>
@forelse($encuestas as $encuesta) @php
$totalHistorico = $encuesta->id_externo === null ? 0 : $totalesHistoricos->get($encuesta->id_externo);
@endphp
<tr><td>{{ $encuesta->id }}</td><td><strong>{{ $encuesta->nombre }}</strong><div class="small text-secondary">{{ Str::limit($encuesta->descripcion ?? '',100) }}</div></td><td>{{ $encuesta->sector?->nombre ?? "Sin asignar" }}</td><td>{{ $encuesta->preguntas_count }}</td><td>{{ $encuesta->created_at->format('d/m/Y H:i') }}</td><td><span class="badge rounded-pill {{ $encuesta->estado==='activa'?'bg-success':'bg-secondary' }}">{{ $encuesta->estado==='activa'?'Activa':'Inactiva' }}</span></td><td>{{ auth()->user()->name }}</td><td><div class="d-flex flex-wrap align-items-center gap-2"><a class="btn btn-sm btn-light border" title="Detalle" href="{{ route('encuestas.show',$encuesta) }}"><i class="bi bi-eye"></i></a>@if($encuesta->estado==='borrador')<a class="btn btn-sm btn-light border" title="Editar" href="{{ route('encuestas.edit',$encuesta) }}"><i class="bi bi-pencil"></i></a>@endif<form method="POST" action="{{ route('encuestas.destroy',$encuesta) }}" onsubmit="return confirm('¿Eliminar esta encuesta?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" @disabled(!in_array($encuesta->estado,['borrador','inactiva'],true) || $totalHistorico !== 0) title="{{ $encuesta->estado==='activa' ? 'Encuesta activa' : ($totalHistorico === null ? 'Historial no verificable' : ($totalHistorico > 0 ? 'Ya tiene registros de envío' : 'Eliminar')) }}"><i class="bi bi-trash"></i></button></form><form method="POST" action="{{ route('encuestas.estado',$encuesta) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="{{ $encuesta->estado==='activa'?'inactiva':'activa' }}"><div class="form-check form-switch mb-0"><input aria-label="{{ $encuesta->estado==='activa'?'Desactivar':'Activar' }}" class="form-check-input" type="checkbox" @checked($encuesta->estado==='activa') @disabled($encuesta->estado!=='activa' && (!$encuesta->sector?->habilitado || !$encuesta->preguntas_count)) onchange="this.form.submit()"><small class="text-secondary">{{ $encuesta->estado==='activa'?'Desactivar':'Activar' }}</small></div></form>@if($totalHistorico > 0)<a class="btn btn-sm btn-outline-primary" href="{{ route('encuestas.resultados',array_filter(['encuesta'=>$encuesta->id,'desde'=>$statsDesde,'hasta'=>$statsHasta])) }}">Ver resultados</a>@endif</div></td></tr>
@empty<tr><td colspan="8" class="text-center text-secondary py-4">No se encontraron encuestas.</td></tr>@endforelse</tbody></table></div>{{ $encuestas->links('pagination::bootstrap-5') }}</div></div>
@endsection
