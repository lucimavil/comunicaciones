<?php

namespace Tests\Feature;

use App\Models\Encuesta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EncuestaResultadosTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://mensajeria.example.test';

    protected function beforeRefreshingDatabase(): void
    {
        // RefreshDatabase nunca debe migrar una base real.
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Las pruebas de encuestas requieren SQLite en memoria.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.encuestas.url' => self::BASE]);
        Http::preventStrayRequests();
    }

    public function test_index_muestra_resumen_global_y_por_tipo_sin_consultar_personas(): void
    {
        $usuario = User::factory()->create();
        $encuesta = $this->encuesta($usuario, 901);
        $resumen = $this->resumen();
        Http::fake([
            self::BASE.'/encuesta-data/resumen?*' => Http::response($resumen),
            self::BASE.'/encuesta-data/resumen-tipo?*' => Http::response([$this->tipo(901), $this->tipo(902)]),
        ]);

        $this->actingAs($usuario)->get(route('encuestas.index', [
            'stats_desde'=>'2026-01-01', 'stats_hasta'=>'2026-01-31',
        ]))->assertOk()
            ->assertSee('33,33%')
            ->assertSee('Encuesta externa de prueba 901')
            ->assertSee('Sin vínculo propio')
            ->assertSee(route('encuestas.resultados', ['encuesta'=>$encuesta->id,'desde'=>'2026-01-01','hasta'=>'2026-01-31']));

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/resumen?start=2026-01-01&end=2026-01-31'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/resumen-tipo?start=2026-01-01&end=2026-01-31'));
    }

    public function test_resultados_usa_id_externo_y_no_el_tipo_de_la_url(): void
    {
        $usuario = User::factory()->create();
        $encuesta = $this->encuesta($usuario, 901);
        Http::fake([self::BASE.'/encuesta-data/resumen-tipo?*' => Http::response([$this->tipo(901)])]);

        $this->actingAs($usuario)->get(route('encuestas.resultados', ['encuesta'=>$encuesta,'tipo'=>902]))
            ->assertOk()->assertSee('33,33%')->assertSee('Tipo 901')
            ->assertSee('no devuelve respuestas ni comentarios');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/resumen-tipo?tipo=901'));
    }

    public function test_seguimiento_del_propietario_no_muestra_datos_personales(): void
    {
        $usuario = User::factory()->create();
        $encuesta = $this->encuesta($usuario, 901);
        Http::fake([self::BASE.'/encuesta-data/detalle-personas?*' => Http::response([[
            'TIPO_ID'=>901,'ENCUESTA_ID'=>10001,'PACIENTE'=>'FICTICIO CONFIDENCIAL',
            'TELEFONO'=>'NUMERO-FICTICIO','ESTADO'=>'INICIADA','PREGUNTA_ACTUAL'=>3,
        ]])]);

        $respuesta = $this->actingAs($usuario)->get(route('encuestas.resultados', [
            'encuesta'=>$encuesta,'vista'=>'seguimiento','desde'=>'2026-01-01','hasta'=>'2026-01-31',
        ]));
        $respuesta->assertOk()->assertSee('10001')->assertSee('INICIADA')
            ->assertDontSee('FICTICIO CONFIDENCIAL')->assertDontSee('NUMERO-FICTICIO');
        $this->assertStringContainsString('no-store', $respuesta->baseResponse->headers->get('Cache-Control'));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/detalle-personas?start=2026-01-01&end=2026-01-31&tipo=901'));
    }

    public function test_no_consulta_la_api_para_un_visitante_o_un_usuario_ajeno(): void
    {
        $dueno = User::factory()->create();
        $otro = User::factory()->create();
        $encuesta = $this->encuesta($dueno, 901);
        $url = route('encuestas.resultados', ['encuesta'=>$encuesta,'vista'=>'seguimiento']);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($otro)->get($url)->assertForbidden();
        $this->get(route('encuestas.resultados',$encuesta))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_encuesta_no_vinculada_no_consulta_la_api_aunque_se_envie_tipo(): void
    {
        $usuario = User::factory()->create();
        $encuesta = $this->encuesta($usuario);
        $this->actingAs($usuario)->get(route('encuestas.resultados', [
            'encuesta'=>$encuesta,'vista'=>'seguimiento','tipo'=>901,
        ]))->assertOk()->assertSee('todavía no está vinculada');
        Http::assertNothingSent();
    }

    public function test_rechaza_periodo_invertido_antes_de_consultar(): void
    {
        $usuario = User::factory()->create();
        $encuesta = $this->encuesta($usuario, 901);
        $this->actingAs($usuario)->get(route('encuestas.resultados', [
            'encuesta'=>$encuesta,'desde'=>'2026-02-01','hasta'=>'2026-01-01',
        ]))->assertSessionHasErrors('hasta');
        Http::assertNothingSent();
    }

    private function encuesta(User $usuario, ?int $tipo = null): Encuesta
    {
        $encuesta = new Encuesta(['nombre'=>'Encuesta local de prueba','user_id'=>$usuario->id,'estado'=>'borrador']);
        $encuesta->id_externo = $tipo;
        $encuesta->save();

        return $encuesta;
    }

    private function resumen(): array
    {
        return [
            'TOTAL'=>9,'GENERADAS'=>0,'INICIADAS'=>5,'FINALIZADAS'=>3,
            'RECHAZADAS'=>1,'ERRORES'=>0,'SIN_TELEFONO'=>0,'TASA_FINALIZACION'=>33.33,
        ];
    }

    private function tipo(int $id): array
    {
        return [
            'TIPO_ID'=>$id,'ENCUESTA'=>'Encuesta externa de prueba '.$id,'SECTOR'=>null,'ACTIVO'=>'S',
        ] + $this->resumen();
    }
}
