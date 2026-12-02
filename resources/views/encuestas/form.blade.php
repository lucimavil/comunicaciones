@extends('layouts.app')
@section('title', 'Configurar encuesta')
@section('content')
<h2 class="section-title">{{ $encuesta->exists ? 'Editar encuesta' : 'Nueva encuesta' }}</h2>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $encuesta->exists ? route('encuestas.update', $encuesta) : route('encuestas.store') }}">
@csrf
@if($encuesta->exists) @method('PUT') @endif
<div class="panel-card mb-3"><h4>1. Información general</h4>
<label class="form-label" for="nombre">Nombre</label><input id="nombre" name="nombre" class="form-control mb-3" maxlength="255" required value="{{ old('nombre', $encuesta->nombre) }}">
<label class="form-label" for="descripcion">Descripción</label><textarea id="descripcion" name="descripcion" class="form-control" maxlength="5000" rows="3">{{ old('descripcion', $encuesta->descripcion) }}</textarea></div>
<div class="panel-card mb-3"><h4>2. Preguntas</h4><div id="preguntas"></div><button type="button" id="agregar" class="btn btn-outline-primary mt-2"><i class="bi bi-plus-lg"></i> Agregar pregunta</button></div>
<div class="panel-card"><h4>3. Guardar borrador</h4><p class="text-secondary">No se enviarán mensajes de WhatsApp en esta etapa.</p><a class="btn btn-light border" href="{{ route('encuestas.index') }}">Cancelar</a> <button class="btn btn-primary">Guardar encuesta</button></div>
</form>
@php
$iniciales = old('preguntas', $encuesta->exists ? $encuesta->preguntas->map(fn($p) => ['texto'=>$p->texto,'tipo'=>$p->tipo,'obligatoria'=>$p->obligatoria,'opciones'=>implode("\n", $p->opciones ?? [])])->all() : []);
@endphp
@endsection
@push('scripts')
<script>
(() => {
const cont = document.getElementById('preguntas');
let next = 0;
function add(p = {}) {
    if (cont.children.length >= 50) return;
    const i = next++;
    const el = document.createElement('div');
    el.className = 'border rounded-3 p-3 mb-3';
    el.innerHTML = '<div class="d-flex justify-content-between"><label class="form-label" for="texto'+i+'">Pregunta</label><button type="button" class="btn btn-sm btn-outline-danger quitar">Quitar</button></div><input id="texto'+i+'" class="form-control mb-2 texto" required maxlength="500" name="preguntas['+i+'][texto]"><label class="form-label">Tipo<select class="form-select tipo" name="preguntas['+i+'][tipo]"><option value="unica">Selección única</option><option value="multiple">Selección múltiple</option><option value="escala">Escala de 1 a 5</option><option value="si_no">Sí / No</option><option value="texto">Texto libre</option></select></label><div class="opciones"><label class="form-label">Opciones (una por línea)</label><textarea class="form-control" maxlength="4000" name="preguntas['+i+'][opciones]" rows="3"></textarea></div><label class="form-check mt-2"><input type="checkbox" class="form-check-input obligatoria" name="preguntas['+i+'][obligatoria]" value="1"> Obligatoria</label>';
    el.querySelector('.texto').value = p.texto || '';
    const tipo = el.querySelector('.tipo');
    tipo.value = p.tipo || 'unica';
    el.querySelector('textarea').value = p.opciones || '';
    el.querySelector('.obligatoria').checked = p.obligatoria === undefined || !!Number(p.obligatoria);
    const sync = () => {const visible = ['unica','multiple'].includes(tipo.value); el.querySelector('.opciones').hidden = !visible; el.querySelector('textarea').required = visible;};
    tipo.addEventListener('change', sync); sync();
    el.querySelector('.quitar').addEventListener('click', () => {if(cont.children.length > 1) el.remove();});
    cont.append(el);
}
const initial = Object.values(@json($iniciales));
initial.length ? initial.forEach(add) : add();
document.getElementById('agregar').addEventListener('click', () => add());
})();
</script>
@endpush
