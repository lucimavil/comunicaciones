<?php

namespace Tests\Feature;

use App\Services\EncuestaEstadisticasService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EncuestaEstadisticasServiceTest extends TestCase
{
    private const BASE = 'https://mensajeria.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.encuestas.url' => self::BASE]);
        Http::preventStrayRequests();
    }

    public function test_resumen_reenvia_fechas_y_respeta_el_total_y_la_tasa_de_la_api(): void
    {
        $datos = [
            'TOTAL'=>9, 'GENERADAS'=>0, 'INICIADAS'=>5, 'FINALIZADAS'=>3,
            'RECHAZADAS'=>1, 'ERRORES'=>0, 'SIN_TELEFONO'=>0, 'TASA_FINALIZACION'=>33.33,
        ];
        Http::fake([self::BASE.'/encuesta-data/resumen?*' => Http::response($datos)]);

        $this->assertSame($datos, app(EncuestaEstadisticasService::class)->resumen('2026-01-01','2026-01-31'));
        Http::assertSent(fn (Request $request) => $this->coincide($request, '/resumen', [
            'start'=>'2026-01-01', 'end'=>'2026-01-31',
        ]));
    }

    public function test_resumen_tipo_admite_identificador_opcional_y_campos_nulos(): void
    {
        $datos = [
            'TIPO_ID'=>901, 'ENCUESTA'=>null, 'SECTOR'=>null, 'ACTIVO'=>'S',
            'TOTAL'=>0, 'GENERADAS'=>0, 'INICIADAS'=>0, 'FINALIZADAS'=>0,
            'RECHAZADAS'=>0, 'TASA_FINALIZACION'=>0,
        ];
        Http::fake([self::BASE.'/encuesta-data/resumen-tipo*' => Http::response([$datos])]);

        $service = app(EncuestaEstadisticasService::class);
        $resumen = $service->resumenTipo();
        $this->assertSame(901, $resumen[0]['TIPO_ID']);
        $this->assertNull($resumen[0]['ENCUESTA']);
        $this->assertNull($resumen[0]['ERRORES']);
        $this->assertSame(0, $resumen[0]['TOTAL']);
        $this->assertSame(0.0, $resumen[0]['TASA_FINALIZACION']);
        $this->assertNotNull($service->resumenTipo(901, null, '2026-01-31'));

        Http::assertSent(fn (Request $request) => $this->coincide($request, '/resumen-tipo', []));
        Http::assertSent(fn (Request $request) => $this->coincide($request, '/resumen-tipo', [
            'end'=>'2026-01-31', 'tipo'=>'901',
        ]));
    }

    public function test_detalle_exige_tipo_y_descarta_campos_personales(): void
    {
        Http::fake([self::BASE.'/encuesta-data/detalle-personas?*' => Http::response([[
            'TIPO_ID'=>901,'ENCUESTA_ID'=>10001,'PACIENTE'=>'PACIENTE FICTICIO',
            'TELEFONO'=>'NO-REAL','CODIGO_PERSONA'=>99999,'ID_ATENCION'=>'FICTICIO',
            'OBSERVACION'=>'PRIVADO','ESTADO'=>'FINALIZADA',
            'FECHA_GENERACION'=>'2026-01-01T12:00:00','FECHA_FIN'=>'2026-01-02T10:30:00',
            'PREGUNTA_ACTUAL'=>4,
        ]])]);

        $service = app(EncuestaEstadisticasService::class);
        $this->assertNull($service->detallePersonas(0));
        Http::assertNothingSent();

        $detalle = $service->detallePersonas(901,'2026-01-01','2026-01-31');
        $this->assertSame([[
            'ENCUESTA_ID'=>10001,'ESTADO'=>'FINALIZADA',
            'FECHA_GENERACION'=>'2026-01-01 12:00:00','FECHA_INICIO'=>null,
            'FECHA_FIN'=>'2026-01-02 10:30:00','FECHA_RECHAZO'=>null,'PREGUNTA_ACTUAL'=>4,
        ]], $detalle);
        Http::assertSent(fn (Request $request) => $this->coincide($request, '/detalle-personas', [
            'start'=>'2026-01-01', 'end'=>'2026-01-31', 'tipo'=>'901',
        ]));
    }

    public function test_distingue_lista_vacia_fallo_http_y_respuesta_con_otro_tipo(): void
    {
        Http::fake([self::BASE.'/encuesta-data/detalle-personas?*' => Http::sequence()
            ->push([], 200)
            ->push(['error'=>'indisponible'], 503)
            ->push([['TIPO_ID'=>902,'ENCUESTA_ID'=>10001]], 200)
            ->push('{}', 200)
        ]);

        $service = app(EncuestaEstadisticasService::class);
        $this->assertSame([], $service->detallePersonas(901));
        $this->assertNull($service->detallePersonas(901));
        $this->assertNull($service->detallePersonas(901));
        $this->assertNull($service->detallePersonas(901));
    }

    public function test_no_convierte_un_resumen_incompleto_en_ceros(): void
    {
        Http::fake([self::BASE.'/encuesta-data/resumen' => Http::response(['TOTAL'=>0])]);

        $this->assertNull(app(EncuestaEstadisticasService::class)->resumen());
    }

    private function coincide(Request $request, string $ruta, array $esperado): bool
    {
        parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

        return $request->method() === 'GET' &&
            parse_url($request->url(), PHP_URL_PATH) === '/encuesta-data'.$ruta &&
            $query == $esperado;
    }
}
