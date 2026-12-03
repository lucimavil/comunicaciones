@php
$tipos=['unica'=>'Opción múltiple · una respuesta','multiple'=>'Opción múltiple','escala'=>'Escala 1 a 5','si_no'=>'Sí / No','texto'=>'Texto libre'];
$detalle=match($p->tipo){'escala'=>'1- Muy mala · 2- Mala · 3- Regular · 4- Buena · 5- Excelente','si_no'=>'1- Sí · 2- No','texto'=>'El paciente escribirá su respuesta libremente',default=>implode(' · ',$p->opciones ?? [])};
@endphp
<div class="d-flex gap-3 align-items-start"><span class="eq-num">{{ $numero }}</span><div><strong>{{ $p->texto }}</strong> <span class="eq-tag">{{ $tipos[$p->tipo] ?? $p->tipo }}</span><div class="small text-secondary mt-2">{{ $detalle }}</div></div></div>