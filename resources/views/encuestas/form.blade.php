@extends('layouts.app')
@section('title', 'Configurar encuesta')
@section('content')
<div class="panel-card mx-auto" style="max-width:1100px">
<h2 class="h4">{{ $encuesta->exists ? 'Editar encuesta' : 'Nueva encuesta' }}</h2>
<p class="text-secondary">Completá los datos y revisá todo antes de guardar</p>
<hr>
<div class="d-flex align-items-center gap-2 mb-4" aria-label="Pasos de la encuesta">
@foreach(['Información','Preguntas','Confirmar'] as $i => $label)
@if($i)<div class="flex-grow-1 border-top"></div>@endif
<div class="d-flex align-items-center gap-2 wizard-marker" data-marker="{{ $i }}"><span class="step-circle">{{ $i+1 }}</span><span>{{ $label }}</span></div>
@endforeach
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form id="encuesta-form" method="POST" action="{{ $encuesta->exists ? route('encuestas.update', $encuesta) : route('encuestas.store') }}">
@csrf
@if($encuesta->exists) @method('PUT') @endif
<div style="min-height:380px">
<section data-step="0">
<h5 class="mb-4">Información de la encuesta</h5>
<label class="form-label fw-semibold" for="nombre">Título *</label><input id="nombre" name="nombre" class="form-control mb-3" maxlength="255" required placeholder="Ej.: Experiencia del paciente – Guardia" value="{{ old('nombre', $encuesta->nombre) }}">
<label class="form-label fw-semibold" for="descripcion">Descripción *</label><textarea id="descripcion" name="descripcion" class="form-control mb-3" maxlength="5000" required rows="3" placeholder="Contá brevemente el objetivo de la encuesta">{{ old('descripcion', $encuesta->descripcion) }}</textarea>
<label class="form-label fw-semibold" for="creador">Creado por</label><input id="creador" class="form-control" readonly value="{{ auth()->user()->name }}">
</section>
<section data-step="1" hidden><h5 class="mb-3">Preguntas de la encuesta</h5><div id="preguntas"></div><button type="button" id="agregar" class="btn btn-outline-primary mt-2"><i class="bi bi-plus-lg"></i> Agregar pregunta</button></section>
<section data-step="2" hidden><h5>Confirmar encuesta</h5><p class="text-secondary">Revisá la información y las preguntas antes de guardar.</p><div class="border rounded p-3 mb-3"><h5 id="resumen-nombre"></h5><p id="resumen-descripcion" class="mb-0" style="white-space:pre-wrap"></p></div><div id="resumen-preguntas"></div><p class="text-secondary">Se guardará como borrador. No se enviarán mensajes de WhatsApp.</p></section>
</div>
<hr>
<div class="d-flex justify-content-between">
<div><a class="btn btn-outline-danger" id="cancelar" href="{{ route('encuestas.index') }}">Cancelar</a><button type="button" id="anterior" class="btn btn-outline-secondary" hidden>← Anterior</button></div>
<div><button type="button" id="siguiente" class="btn btn-primary">Siguiente →</button><button type="submit" id="guardar" class="btn btn-primary" hidden>Guardar encuesta</button></div>
</div>
</form>
</div>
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
const form = document.getElementById('encuesta-form');
const steps = [...form.querySelectorAll('[data-step]')];
const markers = [...document.querySelectorAll('[data-marker]')];
const prev = document.getElementById('anterior'), nextButton = document.getElementById('siguiente'), save = document.getElementById('guardar'), cancel = document.getElementById('cancelar');
let step = 0;
function show(n) {
    step = n;
    steps.forEach((el,i) => el.hidden = i !== n);
    markers.forEach((el,i) => {el.querySelector('.step-circle').classList.toggle('active',i <= n); el.classList.toggle('text-primary',i === n); if(i === n) el.setAttribute('aria-current','step'); else el.removeAttribute('aria-current');});
    prev.hidden = n === 0; cancel.hidden = n !== 0; nextButton.hidden = n === 2; save.hidden = n !== 2;
}
function valid(n) {
    for (const input of steps[n].querySelectorAll('input,textarea,select')) {
        if (!input.checkValidity()) {show(n); input.reportValidity(); return false;}
    }
    if(n === 1) {
        for(const el of cont.children) {
            const tipo = el.querySelector('.tipo').value;
            if(['unica','multiple'].includes(tipo)) {
                const options = [...new Set(el.querySelector('textarea').value.split(/\r?\n/).map(v=>v.trim()).filter(Boolean))];
                if(options.length < 2 || options.length > 20) {show(n); alert('Ingresá entre 2 y 20 opciones distintas por pregunta.'); el.querySelector('textarea').focus(); return false;}
            }
        }
    }
    return true;
}
function resumen() {
    document.getElementById('resumen-nombre').textContent = document.getElementById('nombre').value;
    document.getElementById('resumen-descripcion').textContent = document.getElementById('descripcion').value;
    const target = document.getElementById('resumen-preguntas'); target.replaceChildren();
    [...cont.children].forEach((el,i) => {
        const box = document.createElement('div'); box.className = 'border rounded p-3 mb-2';
        const title = document.createElement('strong'); title.textContent = (i+1)+'. '+el.querySelector('.texto').value+(el.querySelector('.obligatoria').checked?' *':''); box.append(title);
        const tipo = el.querySelector('.tipo'); const detail = document.createElement('div'); detail.className='small text-secondary'; detail.textContent=tipo.selectedOptions[0].textContent; box.append(detail);
        const opts = ['unica','multiple'].includes(tipo.value)?el.querySelector('textarea').value.split(/\r?\n/).map(v=>v.trim()).filter(Boolean):tipo.value==='escala'?['1','2','3','4','5']:tipo.value==='si_no'?['Sí','No']:[];
        opts.forEach(v=>{const line=document.createElement('div'); line.textContent='• '+v; box.append(line);}); target.append(box);
    });
}
nextButton.addEventListener('click',()=>{if(valid(step)){if(step===1) resumen();show(step+1);}});
prev.addEventListener('click',()=>show(step-1));
form.noValidate=true;
form.addEventListener('submit',e=>{if(step!==2){e.preventDefault();nextButton.click();return;}if(!valid(0)||!valid(1))e.preventDefault();});
show(0);
initial.length ? initial.forEach(add) : add();
document.getElementById('agregar').addEventListener('click', () => add());
})();
</script>
@endpush
