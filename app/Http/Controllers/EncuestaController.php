<?php
namespace App\Http\Controllers;
use App\Models\Encuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EncuestaController extends Controller {
    public function index(Request $request) {
        $filters = $request->validate(['sector_id'=>'nullable|exists:encuesta_sectores,id','estado'=>'nullable|in:activa,inactiva','titulo'=>'nullable|string|max:255','desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d|after_or_equal:desde']);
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
        return view('encuestas.index', compact('encuestas','activas','filters','sectores'));
    }
    public function resultados(Request $request, Encuesta $encuesta) {
        $this->autorizar($encuesta);
        $periodo = $request->validate(['desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d|after_or_equal:desde']);
        $desde = $periodo['desde'] ?? now()->subDays(29)->toDateString();
        $hasta = $periodo['hasta'] ?? now()->toDateString();
        return view('encuestas.resultados', compact('encuesta','desde','hasta'));
    }
    public function create() {
        return view('encuestas.form', ['encuesta' => new Encuesta(), 'sectores' => \App\Models\EncuestaSector::orderBy('nombre')->get()]);
    }
    public function show(Encuesta $encuesta) {
        $this->autorizar($encuesta);
        return view('encuestas.show', compact('encuesta'));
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
    public function destroy(Encuesta $encuesta) {
        $this->autorizar($encuesta);
        abort_unless($encuesta->estado === 'borrador', 409);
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
            'preguntas.*.tipo' => 'required|in:unica,multiple,escala,si_no,texto',
            'preguntas.*.obligatoria' => 'nullable|boolean',
            'preguntas.*.opciones' => 'nullable|string|max:4000',
        ]);
        $preguntas = [];
        foreach ($data['preguntas'] as $i => $p) {
            $opciones = null;
            if (in_array($p['tipo'], ['unica', 'multiple'])) {
                $opciones = array_values(array_unique(array_filter(array_map('trim', preg_split('/\\R/', $p['opciones'] ?? '')), fn($v) => $v !== '')));
                if (count($opciones) < 2 || count($opciones) > 20) {
                    throw ValidationException::withMessages(["preguntas.$i.opciones" => 'Ingresá entre 2 y 20 opciones distintas.']);
                }
            } elseif ($p['tipo'] === 'escala') {
                $opciones = ['1','2','3','4','5'];
            } elseif ($p['tipo'] === 'si_no') {
                $opciones = ['Sí','No'];
            }
            $preguntas[] = ['texto' => $p['texto'], 'tipo' => $p['tipo'], 'obligatoria' => $p['obligatoria'] ?? false, 'orden' => count($preguntas)+1, 'opciones' => $opciones];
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
