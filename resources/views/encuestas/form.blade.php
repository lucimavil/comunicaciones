@extends('layouts.app')
@section('title', 'Configurar encuesta')
@section('content')
<style>
.eq-wizard hr{margin:22px 0!important;opacity:.18}.eq-wizard .wizard-marker{padding:5px 0}.eq-wizard .step-circle{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;color:#475569;font-weight:700;flex-shrink:0}.eq-wizard .step-circle.active{background:#2075d8;color:#fff;border-color:#2075d8}.eq-wizard #resumen-preguntas .badge{background:#e5f0fc!important;color:#155fa9!important;font-size:14px;font-weight:700;min-width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center}.eq-wizard #resumen-preguntas>div{padding:16px 0!important}.eq-wizard [data-step]{padding:8px 0 12px}.eq-wizard [hidden]{display:none!important}
.eq-wizard .badge-soft-primary, #pregunta-modal .badge-soft-primary{background:#e5effa!important;color:#17578e!important;font-weight:600;font-size:11px;padding:5px 8px}
</style>
<div class="panel-card eq-wizard mx-auto" style="max-width:1100px">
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
<label class="form-label fw-semibold" for="sector_id">Sector o servicio asociado *</label><select id="sector_id" name="sector_id" class="form-select mb-2" required><option value="">Seleccioná un sector</option>@foreach($sectores as $sector)<option value="{{ $sector->id }}" @disabled(!$sector->habilitado) @selected($sector->habilitado && (string)old('sector_id',$encuesta->sector_id)===(string)$sector->id)>{{ $sector->nombre }}{{ $sector->habilitado ? '' : ' (Próximamente)' }}</option>@endforeach</select><p class="small text-secondary mb-3">Servicio al que corresponde la encuesta.</p>
<label class="form-label fw-semibold" for="creador">Creado por</label><input id="creador" class="form-control" readonly value="{{ auth()->user()->name }}">
</section>
<section data-step="1" hidden>
<div class="d-flex justify-content-between align-items-center mb-3"><h6 class="mb-0">Preguntas de la encuesta</h6><button type="button" id="agregar" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Agregar pregunta</button></div>
<div id="preguntas"></div><div id="empty" class="border rounded text-center p-5 text-secondary">Todavía no hay preguntas. Agregá la primera para continuar.</div>
<div id="payload"></div></section>
<section data-step="2" hidden><h6 class="mb-3">Confirmá la encuesta</h6><div class="bg-light rounded p-3 mb-3"><small class="text-secondary">TÍTULO</small><div class="fw-bold" id="resumen-nombre"></div><small class="text-secondary d-block mt-2">DESCRIPCIÓN</small><p id="resumen-descripcion" class="mb-2" style="white-space:pre-wrap"></p><small class="text-secondary d-block">SECTOR</small><div id="resumen-sector" class="fw-semibold"></div></div><h6 id="cantidad"></h6><div id="resumen-preguntas"></div>
<div class="border rounded p-3 mt-3"><h6>Estado de la encuesta</h6><label class="d-block p-2"><input type="radio" checked name="estado_visual" value="inactiva"> <strong>Inactiva</strong><small class="d-block text-secondary ms-4">La encuesta se guarda pero no se envía a pacientes</small></label><label class="d-block p-2"><input type="radio" name="estado_visual" value="activa"> <strong>Activa</strong><small class="d-block ms-4">Activación administrativa. Los envíos automáticos todavía no están habilitados.</small></label></div></section>
</div><hr><div class="d-flex justify-content-between"><div class="d-flex gap-2"><button type="button" id="anterior" class="btn btn-light border" hidden>← Anterior</button><a class="btn btn-outline-danger" href="{{ route('encuestas.index') }}">Cancelar</a></div><div><button type="button" id="siguiente" class="btn btn-primary">Siguiente →</button><button type="submit" id="guardar" class="btn btn-primary" hidden>Guardar encuesta</button></div></div>
</form>
</div>
<div class="modal fade" id="pregunta-modal" tabindex="-1" aria-labelledby="modal-titulo"><div class="modal-dialog modal-dialog-centered modal-lg" style="max-width:640px"><div class="modal-content rounded-3"><div class="modal-header"><div><h6 id="modal-titulo">Agregar pregunta</h6><small class="text-secondary">Definí la pregunta y sus opciones de respuesta.</small></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body p-4"><div id="modal-error" class="alert alert-danger" hidden></div><label for="q-text" class="form-label fw-semibold">Texto de la pregunta *</label><textarea id="q-text" class="form-control mb-3" rows="3" maxlength="500"></textarea><label for="q-type" class="form-label fw-semibold">Tipo de pregunta *</label><select id="q-type" class="form-select mb-3"><option value="unica">Opción múltiple – una respuesta</option><option value="multiple">Opción múltiple – varias respuestas</option><option value="escala">Escala 1 a 5</option><option value="si_no">Sí / No</option><option value="texto">Texto libre</option></select><div id="q-options-box" class="bg-light border rounded p-3"><div class="d-flex justify-content-between mb-3"><strong>Opciones de respuesta</strong><button type="button" class="btn btn-link p-0" id="q-add">+ Agregar opción</button></div><div id="q-options"></div></div><p id="q-hint" class="text-secondary mt-2"></p><label class="form-check mt-3"><input id="q-required" type="checkbox" class="form-check-input"> Pregunta obligatoria</label></div><div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button><button type="button" id="q-save" class="btn btn-primary">Guardar pregunta</button></div></div></div></div>
@php
$iniciales = old('preguntas', $encuesta->exists ? $encuesta->preguntas->map(fn($p) => ['texto'=>$p->texto,'tipo'=>$p->tipo,'obligatoria'=>$p->obligatoria,'opciones'=>implode("\n", $p->opciones ?? [])])->all() : []);
@endphp
@endsection
@push('scripts')
<script>
(() => {
const $ = id => document.getElementById(id);
const labels={unica:'Opción múltiple · una respuesta',multiple:'Opción múltiple',escala:'Escala 1 a 5',si_no:'Sí / No',texto:'Texto libre'};
const fixed={escala:'1- Muy mala · 2- Mala · 3- Regular · 4- Buena · 5- Excelente',si_no:'1- Sí · 2- No',texto:'El paciente escribirá su respuesta libremente'};
let questions=Object.values(@json($iniciales)).map(p=>({...p,obligatoria:!!Number(p.obligatoria),opciones:(p.opciones||'').split(/\r?\n/).filter(Boolean)}));
let editing=-1,step=0,drag=-1;
const modal=new bootstrap.Modal($('pregunta-modal'));
function node(tag,cls,text){const e=document.createElement(tag);e.className=cls;if(text!==undefined)e.textContent=text;return e;}
function button(icon,title,fn,cls='btn btn-sm btn-light border'){const b=node('button',cls);b.type='button';b.title=title;b.setAttribute('aria-label',title);b.append(node('i','bi '+icon));b.addEventListener('click',fn);return b;}
function desc(p){return fixed[p.tipo]||p.opciones.join(' · ');}
function render(){
const list=$('preguntas');list.replaceChildren();$('empty').hidden=questions.length>0;
questions.forEach((p,i)=>{
const row=node('div','border rounded-3 p-3 mb-2 d-flex gap-3 align-items-start');row.draggable=true;
row.addEventListener('dragstart',e=>{drag=i;e.dataTransfer.setData('text/plain',String(i));row.classList.add('border-primary');});
row.addEventListener('dragend',()=>{drag=-1;row.classList.remove('border-primary');});
row.addEventListener('dragover',e=>e.preventDefault());
row.addEventListener('drop',e=>{e.preventDefault();if(drag>=0&&drag!==i){const [q]=questions.splice(drag,1);questions.splice(i,0,q);render();}drag=-1;});
const grip=node('i','bi bi-grip-vertical text-secondary');grip.style.cursor='grab';row.append(grip,node('strong','',String(i+1)+'.'));
const body=node('div','flex-grow-1');body.append(node('strong','',p.texto),node('span','badge badge-soft-primary ms-2',labels[p.tipo]),node('div','small text-secondary mt-2',desc(p)));row.append(body);
const actions=node('div','d-flex gap-1');actions.append(button('bi-pencil','Editar',()=>open(i)),button('bi-trash','Eliminar',()=>{if(confirm('¿Eliminar esta pregunta?')){questions.splice(i,1);render();}},'btn btn-sm btn-outline-danger'),button('bi-arrow-up','Subir',()=>{if(i>0){[questions[i-1],questions[i]]=[questions[i],questions[i-1]];render();}}),button('bi-arrow-down','Bajar',()=>{if(i<questions.length-1){[questions[i+1],questions[i]]=[questions[i],questions[i+1]];render();}}));row.append(actions);list.append(row);
});}
function option(value=''){const box=$('q-options');if(box.children.length>=20)return;const row=node('div','d-flex align-items-center gap-2 mb-2');const n=node('span','badge badge-soft-primary');const input=node('input','form-control');input.value=value;input.placeholder='Opción de respuesta';input.maxLength=500;row.append(n,input,button('bi-x','Quitar opción',()=>{row.remove();number();}));box.append(row);number();}
function number(){[...$('q-options').children].forEach((r,i)=>r.firstChild.textContent=i+1);}
function sync(){const t=$('q-type').value;const choice=['unica','multiple'].includes(t);$('q-options-box').hidden=!choice;$('q-hint').textContent=fixed[t]||'';}
function open(i){editing=i;const p=questions[i]||{texto:'',tipo:'unica',obligatoria:true,opciones:['','']};$('modal-titulo').textContent=i<0?'Agregar pregunta':'Editar pregunta';$('q-text').value=p.texto;$('q-type').value=p.tipo;$('q-required').checked=p.obligatoria;$('q-options').replaceChildren();(p.opciones.length?p.opciones:['','']).forEach(option);$('modal-error').hidden=true;sync();modal.show();}
$('agregar').onclick=()=>{if(questions.length<50)open(-1);else alert('Máximo 50 preguntas.');};$('q-add').onclick=()=>option();$('q-type').onchange=sync;
$('q-save').onclick=()=>{const texto=$('q-text').value.trim(),tipo=$('q-type').value;const opciones=['unica','multiple'].includes(tipo)?[...new Set([...$('q-options').querySelectorAll('input')].map(e=>e.value.trim()).filter(Boolean))]:[];const error=!texto?'Ingresá el texto de la pregunta.':(['unica','multiple'].includes(tipo)&&(opciones.length<2||opciones.join('\n').length>4000))?'Ingresá al menos dos opciones distintas (máximo 4000 caracteres en total).':'';if(error){$('modal-error').textContent=error;$('modal-error').hidden=false;return;}const p={texto,tipo,opciones,obligatoria:$('q-required').checked};if(editing<0)questions.push(p);else questions[editing]=p;render();modal.hide();};
const form=$('encuesta-form'),steps=[...form.querySelectorAll('[data-step]')],markers=[...document.querySelectorAll('[data-marker]')];
function show(n){step=n;steps.forEach((e,i)=>e.hidden=i!==n);markers.forEach((e,i)=>{const circle=e.querySelector('.step-circle');circle.classList.toggle('active',i<=n);circle.textContent=i<n?'✓':i+1;e.classList.toggle('text-primary',i===n);});$('anterior').hidden=n===0;$('siguiente').hidden=n===2;$('guardar').hidden=n!==2;}
function valid(n){if(n===0){for(const id of ['nombre','descripcion','sector_id']){if(!$(id).value.trim()||!$(id).checkValidity()){show(0);$(id).focus();$(id).reportValidity();return false;}}}if(n===1&&!questions.length){show(1);alert('Agregá al menos una pregunta.');return false;}return true;}
function summary(){$('resumen-sector').textContent=$('sector_id').selectedOptions[0].textContent;$('resumen-nombre').textContent=$('nombre').value;$('resumen-descripcion').textContent=$('descripcion').value;$('cantidad').textContent='Preguntas ('+questions.length+')';const target=$('resumen-preguntas');target.replaceChildren();questions.forEach((p,i)=>{const row=node('div','d-flex gap-3 border-bottom py-3');row.append(node('span','badge rounded-pill badge-soft-primary align-self-start',String(i+1)));const body=node('div','');body.append(node('strong','',p.texto),node('div','small text-secondary mt-1',labels[p.tipo]+' · '+desc(p)));row.append(body);target.append(row);});}
$('siguiente').onclick=()=>{if(valid(step)){if(step===1)summary();show(step+1);}};$('anterior').onclick=()=>show(step-1);
form.noValidate=true;form.addEventListener('submit',e=>{if(step!==2){e.preventDefault();$('siguiente').click();return;}if(!valid(0)||!valid(1)){e.preventDefault();return;}const payload=$('payload');payload.replaceChildren();questions.forEach((p,i)=>{Object.entries({...p,obligatoria:p.obligatoria?'1':'0',opciones:p.opciones.join('\n')}).forEach(([k,v])=>{const input=node('input','');input.type='hidden';input.name='preguntas['+i+']['+k+']';input.value=v;payload.append(input);});});});
render();show(0);
})();
</script>
@endpush
