@extends('layouts.app')
@section('title', 'Encuestas')
@section('content')
<div class="hero-card-comunicaciones mb-4">
    <h1>Encuestas</h1><p>Diseñá cuestionarios y gestioná la experiencia de los pacientes.</p>
</div>
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="stat-card"><div class="stat-label">Mis encuestas</div><div class="stat-value">{{ $total }}</div></div></div>
    <div class="col-md-6"><div class="stat-card"><div class="stat-label">Borradores</div><div class="stat-value">{{ $borradores }}</div></div></div>
</div>
<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center mb-3"><h3 class="section-title mb-0">Mis encuestas</h3><a class="btn btn-primary" href="{{ route('encuestas.create') }}"><i class="bi bi-plus-lg"></i> Nueva encuesta</a></div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Encuesta</th><th>Preguntas</th><th>Estado</th><th>Creación</th><th>Acciones</th></tr></thead><tbody>
    @forelse($encuestas as $encuesta)
    <tr><td><strong>{{ $encuesta->nombre }}</strong><div class="small text-secondary">{{ Str::limit($encuesta->descripcion ?? '', 100) }}</div></td><td>{{ $encuesta->preguntas_count }}</td><td><span class="badge badge-soft-primary">{{ ucfirst($encuesta->estado) }}</span></td><td>{{ $encuesta->created_at->format('d/m/Y') }}</td><td>
    <a class="btn btn-sm btn-light border" href="{{ route('encuestas.show', $encuesta) }}" title="Ver"><i class="bi bi-eye"></i></a>
    @if($encuesta->estado === 'borrador')
    <a class="btn btn-sm btn-light border" href="{{ route('encuestas.edit', $encuesta) }}" title="Editar"><i class="bi bi-pencil"></i></a>
    <form class="d-inline" method="POST" action="{{ route('encuestas.destroy', $encuesta) }}" onsubmit="return confirm('¿Eliminar esta encuesta?')">@csrf @method('DELETE')<button class="btn btn-sm btn-light border text-danger" title="Eliminar"><i class="bi bi-trash"></i></button></form>
    @endif
    </td></tr>
    @empty <tr><td colspan="5" class="text-center text-secondary py-4">Todavía no hay encuestas. Creá la primera.</td></tr> @endforelse
    </tbody></table></div>
    {{ $encuestas->links('pagination::bootstrap-5') }}
</div>
@endsection
