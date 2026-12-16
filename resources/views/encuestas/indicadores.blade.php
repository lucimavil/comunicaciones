<div class="row g-3 mb-3">
    @foreach($indicadores as $label=>[$campo,$color])
        @php
            $valor = $resumen[$campo] ?? null;
            $esTasa = $campo === 'TASA_FINALIZACION';
        @endphp
        <div class="col-6 {{ count($indicadores)===4 ? 'col-lg-3' : 'col-md-4' }}">
            <div class="eq-card eq-kpi h-100">
                <small>{{ $label }}</small>
                <strong style="color:{{ $color }}">{{ $valor === null ? '—' : ($esTasa ? number_format($valor,2,',','.').'%' : number_format($valor,0,',','.')) }}</strong>
                @if($esTasa)<small>Finalizadas / total</small>@endif
            </div>
        </div>
    @endforeach
</div>
