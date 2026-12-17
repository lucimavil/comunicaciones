@extends('layouts.app')
@section('title','Detalle de encuesta')
@section('content')
@include('encuestas.estilos')
<div class="eq-wrap mx-auto" style="max-width:1200px"><div class="d-flex justify-content-between align-items-center mb-3"><div><small class="text-primary fw-bold">DETALLE DE ENCUESTA</small><h4 class="mt-2">{{ $encuesta->nombre }} <span class="badge rounded-pill {{ $encuesta->estado==='activa'?'bg-success':'bg-secondary' }}">{{ $encuesta->estado==='activa'?'Activa':'Inactiva' }}</span></h4><p class="text-secondary mb-0">Consultá la configuración y las preguntas de la encuesta.</p></div><a class="btn btn-light border" href="{{ route('encuestas.index') }}">← Volver</a></div>
@if($encuesta->estado==='activa')<div class="alert alert-info">La encuesta está activa y no puede editarse.</div>@endif
<div class="eq-card mb-3"><h6 class="mb-3">Información</h6><div class="row g-4"><div class="col-md-6"><div class="eq-label">Título</div><strong>{{ $encuesta->nombre }}</strong></div><div class="col-md-6"><div class="eq-label">Creado por</div><strong>{{ auth()->user()->name }}</strong></div><div class="col-md-6"><div class="eq-label">Sector</div><strong>{{ $encuesta->sector?->nombre ?? "Sin asignar" }}</strong></div><div class="col-md-6"><div class="eq-label">Descripción</div><strong>{{ $encuesta->descripcion }}</strong></div><div class="col-md-6"><div class="eq-label">Fecha de creación</div><strong>{{ $encuesta->created_at->format('d/m/Y H:i') }}</strong></div></div></div>
<div class="eq-card"><h6>Preguntas</h6>@forelse($encuesta->preguntas as $p)<div class="border-bottom py-3">@include('encuestas.pregunta_info',['numero'=>$loop->iteration])</div>
@empty
<p class="text-secondary">Sin preguntas.</p> 
@endforelse
</div><div class="mt-3 d-flex gap-2">@if($encuesta->estado==='borrador')<a class="btn btn-light border" href="{{ route('encuestas.edit',$encuesta) }}">Editar encuesta</a>
@endif
@if($totalHistorico > 0)<a class="btn btn-outline-primary" href="{{ route('encuestas.resultados',$encuesta) }}">Ver resultados</a>@endif</div></div>
@endsection