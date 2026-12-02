@extends('layouts.app')
@section('title', 'Detalle de encuesta')
@section('content')
<div class="panel-card mb-3"><a href="{{ route('encuestas.index') }}" class="btn btn-light border mb-3">Volver</a><h2>{{ $encuesta->nombre }}</h2><p>{{ $encuesta->descripcion }}</p><span class="badge badge-soft-primary">{{ ucfirst($encuesta->estado) }}</span></div>
<div class="panel-card"><h4>Vista previa del cuestionario</h4>
@foreach($encuesta->preguntas as $p)
<div class="border-bottom py-3"><strong>{{ $loop->iteration }}. {{ $p->texto }} @if($p->obligatoria)<span class="text-danger">*</span>@endif</strong>
@if($p->tipo === 'texto')<textarea class="form-control mt-2" disabled placeholder="Respuesta libre"></textarea>
@else @foreach($p->opciones ?? [] as $opcion)<div class="form-check"><input class="form-check-input" type="{{ $p->tipo === 'multiple' ? 'checkbox' : 'radio' }}" disabled><span>{{ $opcion }}</span></div>@endforeach @endif
</div>
@endforeach
@if($encuesta->estado === 'borrador')<a class="btn btn-primary mt-3" href="{{ route('encuestas.edit', $encuesta) }}">Editar encuesta</a>@endif
</div>
@endsection
