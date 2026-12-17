@extends('layouts.app')

@section('content')
<div class="container">

   <div class="hero-card mb-4">
                <span class="badge text-bg-light text-primary d-inline-flex align-items-center px-3 py-2 rounded-pill mb-3" style="width: fit-content;">
                    <i class="bi bi-whatsapp me-2"></i>
                </span>
                <h1>Bienvenido al Sistema de Comunicaciones por Whatsapp</h1>
                <p>Gestioná campañas, segmentá pacientes, programá envíos y seguí resultados desde un único tablero.</p>
            </div>


    <div class="row g-4">

        <!-- campañas -->
        <div class="col-md-4">
            <a href="{{ route('campanias.index') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="fw-bold text-primary">Campañas</h5>
                        <p class="text-muted">
                            Gestión de campañas y mensajería institucional.
                        </p>
                    </div>
                </div>
            </a>
        </div>
         <!-- Comunicación Interna -->
        <div class="col-md-4">
            <a href="{{ route('comunicacion.index') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="fw-bold text-primary">Comunicación Interna</h5>
                        <p class="text-muted">
                            Gestión de comunicación interna.
                        </p>
                    </div>
                </div>
            </a>
        </div>
   <!-- Mensajeria -->
        <div class="col-md-4">
            <a href="{{ route('mensajeria.index') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="fw-bold text-primary">Mensajeria</h5>
                        <p class="text-muted">
                            Dashboard y seguimiento de mensajes de WhatsApp.

                        </p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">

    <a
        href="{{ route('interconsultas.index') }}"
        class="text-decoration-none"
    >

        <div class="card shadow-sm border-0 h-100">

            <div class="card-body">

                <h5 class="fw-bold text-primary">
                    Interconsultas
                </h5>

                <p class="text-muted">
                    Seguimiento de interconsultas,
                    tiempos de respuesta y mensajería.
                </p>

            </div>

        </div>

    </a>

</div>
        <!-- Encuestas -->
        <div class="col-md-4">
            <a href="{{ route('encuestas.index') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="fw-bold text-primary">Encuestas</h5>
                        <p class="text-muted">
                            Gestión de encuestas, seguimiento de respuestas y análisis de resultados.
                        </p>
                    </div>
                </div>
            </a>
        </div>

    </div>

</div>
@endsection