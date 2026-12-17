<?php
namespace App\Http\Controllers;
use App\Models\Encuesta;
use App\Services\EncuestaEstadisticasService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EncuestaController extends Controller {
    public function index(Request $request, EncuestaEstadisticasService $estadisticas) {
        $filters = $request->validate(['sector_id'=>'nullable|exists:encuesta_sectores,id','estado'=>'nullable|in:activa,inactiva','titulo'=>'nullable|string|max:255','desde'=>'nullable|date_format:Y-m-d','hasta'=>['nullable','date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])], 'stats_desde'=>'nullable|date_format:Y-m-d', 'stats_hasta'=>['nullable','date_format:Y-m-d', ...($request->filled('stats_desde') ? ['after_or_equal:stats_desde'] : [])]]);
        $base = Encuesta::where('user_id', $request->user()->id);
        if (!empty($filters['estado'])) {
            if ($filters['estado'] === 'activa') $base->where('estado','activa');
            else $base->whereIn('estado',['borrador','inactiva']);
        }
        if (!empty($filters['titulo'])) $base->whereRaw('LOWER(nombre) LIKE ?', ['%'.mb_strtolower($filters['titulo']).'%']);
        if (!empty($filters['desde'])) $base->whereDate('created_at','>=',$filters['desde']);
        if (!empty($filters['hasta'])) $base->whereDate('created_at','<=',$filters['hasta']);
        if (!empty($filters['sector_id'])) $base->where('sector_id',$filters['sector_id']);
        $sectores = \App\Models\EncuestaSector::orderBy('nombre')->get();
        $activas = (clone $base)->where('estado','activa')->count();
        $encuestas = $base->with('sector')->withCount('preguntas')->latest()->paginate(15)->withQueryString();
        $statsDesde = $filters['stats_desde'] ?? null;
        $statsHasta = $filters['stats_hasta'] ?? null;
        $resumen = $estadisticas->resumen($statsDesde, $statsHasta);
        $resumenTipos = $estadisticas->resumenTipo(null, $statsDesde, $statsHasta);
        $historial = ($statsDesde || $statsHasta) ? $estadisticas->resumenTipo() : $resumenTipos;
        $totalesHistoricos = collect($historial ?? [])->pluck('TOTAL','TIPO_ID');
        // No deducir el identificador externo a partir del ID o del nombre local.
        $vinculadas = Encuesta::where('user_id', $request->user()->id)
            ->whereNotNull('id_externo')->get(['id', 'id_externo'])->keyBy('id_externo');
        return response()->view('encuestas.index', compact('encuestas','activas','filters','sectores','statsDesde','statsHasta','resumen','resumenTipos','vinculadas','totalesHistoricos'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function resultados(Request $request, Encuesta $encuesta, EncuestaEstadisticasService $estadisticas) {
        $this->autorizar($encuesta);
        $periodo = $request->validate([
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
            'vista' => 'nullable|in:resultados,seguimiento',
            'pagina' => 'nullable|integer|min:1|max:1000000',
        ]);
        $desde = $periodo['desde'] ?? null;
        $hasta = $periodo['hasta'] ?? null;
        $vista = $periodo['vista'] ?? 'resultados';
        $vinculada = $encuesta->id_externo > 0;
        $resumen = null;
        $sinDatos = false;
        $detalle = null;

        if ($vinculada) {
            if ($vista === 'seguimiento') {
                $registros = $estadisticas->detallePersonas($encuesta->id_externo, $desde, $hasta);
                if ($registros !== null) {
                    $pagina = (int) ($periodo['pagina'] ?? 1);
                    $porPagina = 25;
                    $detalle = new LengthAwarePaginator(
                        array_slice($registros, ($pagina - 1) * $porPagina, $porPagina),
                        count($registros),
                        $porPagina,
                        $pagina,
                        ['path' => $request->url(), 'pageName' => 'pagina']
                    );
                    $detalle->appends(array_filter(['desde'=>$desde,'hasta'=>$hasta,'vista'=>$vista]));
                }
            } else {
                $tipos = $estadisticas->resumenTipo($encuesta->id_externo, $desde, $hasta);
                $sinDatos = $tipos === [];
                $resumen = $tipos[0] ?? null;
            }
        }

        return response()->view('encuestas.resultados', compact('encuesta','desde','hasta','vista','vinculada','resumen','sinDatos','detalle'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function create() {
        return view('encuestas.form', ['encuesta' => new Encuesta(), 'sectores' => \App\Models\EncuestaSector::orderBy('nombre')->get()]);
    }
    public function show(Encuesta $encuesta, EncuestaEstadisticasService $estadisticas) {
        $this->autorizar($encuesta);
        $totalHistorico = $this->totalHistorico($encuesta, $estadisticas);
        return view('encuestas.show', compact('encuesta','totalHistorico'));
    }
    public function edit(Encuesta $encuesta) {
        $this->autorizar($encuesta);
        abort_unless($encuesta->estado === 'borrador', 409);
        return view('encuestas.form', ['encuesta'=>$encuesta,'sectores'=>\App\Models\EncuestaSector::orderBy('nombre')->get()]);
    }
    public function store(Request $request) {
        return $this->guardar($request, new Encuesta());
    }
    public function update(Request $request, Encuesta $encuesta) {
        $this->autorizar($encuesta);
        abort_unless($encuesta->estado === 'borrador', 409);
        return $this->guardar($request, $encuesta);
    }
    public function destroy(Encuesta $encuesta, EncuestaEstadisticasService $estadisticas) {
        $this->autorizar($encuesta);
        abort_unless(in_array($encuesta->estado, ['borrador','inactiva'], true), 409);
        abort_unless($this->totalHistorico($encuesta, $estadisticas) === 0, 409, 'No se puede eliminar: existen registros o no se pudo verificar el historial.');
        $encuesta->delete();
        return redirect()->route('encuestas.index')->with('success', 'Encuesta eliminada.');
    }
    public function estado(Request $request, Encuesta $encuesta) {
        $this->autorizar($encuesta);
        $data = $request->validate(['estado'=>'required|in:activa,inactiva']);
        if ($data['estado'] === 'activa' && (!$encuesta->sector?->habilitado || !$encuesta->preguntas()->exists())) {
            return back()->withErrors(['estado'=>'Asigná un sector habilitado y al menos una pregunta antes de activar.']);
        }
        $encuesta->estado = $data['estado'] === 'activa' ? 'activa' : 'borrador';
        $encuesta->save();
        return back()->with('success','Estado actualizado. No se realizan envíos automáticos.');
    }
    private function totalHistorico(Encuesta $encuesta, EncuestaEstadisticasService $estadisticas): ?int {
        if ($encuesta->id_externo === null) return 0;
        $tipos = $estadisticas->resumenTipo($encuesta->id_externo);
        return $tipos[0]['TOTAL'] ?? null;
    }
    private function autorizar(Encuesta $encuesta): void {
        abort_unless((string) $encuesta->user_id === (string) auth()->id(), 403);
    }
    private function guardar(Request $request, Encuesta $encuesta) {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'sector_id' => ['required', \Illuminate\Validation\Rule::exists('encuesta_sectores','id')->where('habilitado',true)],
            'estado_visual' => 'nullable|in:activa,inactiva',
            'descripcion' => 'required|string|max:5000',
            'preguntas' => 'required|array|min:1|max:50',
            'preguntas.*.texto' => 'required|string|max:500',
            'preguntas.*.tipo' => 'required|in:unica,escala,si_no,texto',
            'preguntas.*.obligatoria' => 'nullable|boolean',
            'preguntas.*.opciones' => 'nullable|string|max:4000',
        ]);
        $preguntas = [];
        foreach ($data['preguntas'] as $i => $p) {
            $opciones = null;
            if ($p['tipo'] === 'unica') {
                $opciones = array_values(array_unique(array_filter(array_map('trim', preg_split('/\\R/', $p['opciones'] ?? '')), fn($v) => $v !== '')));
                if (count($opciones) < 2 || count($opciones) > 20) {
                    throw ValidationException::withMessages(["preguntas.$i.opciones" => 'Ingresá entre 2 y 20 opciones distintas.']);
                }
            } elseif ($p['tipo'] === 'escala') {
                $opciones = ['1','2','3','4','5'];
            } elseif ($p['tipo'] === 'si_no') {
                $opciones = ['Sí','No'];
            }
            $preguntas[] = ['texto' => $p['texto'], 'tipo' => $p['tipo'], 'obligatoria' => true, 'orden' => count($preguntas)+1, 'opciones' => $opciones];
        }
        DB::transaction(function () use ($encuesta, $data, $preguntas, $request) {
            $encuesta->fill(['sector_id' => $data['sector_id'], 'nombre' => $data['nombre'], 'descripcion' => $data['descripcion'] ?? null]);
            if (!$encuesta->exists) {
                $encuesta->estado = 'borrador';
                $encuesta->user_id = $request->user()->id;
            }
            $encuesta->estado = ($data['estado_visual'] ?? 'inactiva') === 'activa' ? 'activa' : 'borrador';
            $encuesta->save();
            $encuesta->preguntas()->delete();
            $encuesta->preguntas()->createMany($preguntas);
        });
        return redirect()->route('encuestas.index')->with('success', 'Encuesta guardada.');
    }
}
