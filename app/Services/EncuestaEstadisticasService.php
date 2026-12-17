<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EncuestaEstadisticasService
{
    /**
     * null = servicio no disponible o respuesta inválida; [] = sin registros.
     * Las consultas son de solo lectura y nunca registran el cuerpo de la respuesta.
     */
    public function resumen(?string $desde = null, ?string $hasta = null): ?array
    {
        $data = $this->consultar('resumen', $desde, $hasta);

        return is_object($data) ? $this->normalizarResumen($data, true) : null;
    }

    public function resumenTipo(?int $tipo = null, ?string $desde = null, ?string $hasta = null): ?array
    {
        if ($tipo !== null && $tipo < 1) {
            return null;
        }

        $data = $this->consultar('resumen-tipo', $desde, $hasta, $tipo);
        if (!is_array($data)) {
            return null;
        }

        $tipos = [];
        foreach ($data as $item) {
            if (!is_object($item)) {
                return null;
            }
            $id = $this->entero($item->TIPO_ID ?? null);
            $resumen = $this->normalizarResumen($item);
            if (!$id || $resumen === null || ($tipo !== null && $id !== $tipo) || isset($tipos[$id])) {
                return null;
            }
            $tipos[$id] = [
                'TIPO_ID' => $id,
                'ENCUESTA' => $this->texto($item->ENCUESTA ?? null),
                'SECTOR' => $this->texto($item->SECTOR ?? null),
                'ACTIVO' => in_array($item->ACTIVO ?? null, ['S', 'N'], true) ? $item->ACTIVO : null,
            ] + $resumen;
        }

        return array_values($tipos);
    }

    public function detallePersonas(int $tipo, ?string $desde = null, ?string $hasta = null): ?array
    {
        if ($tipo < 1) {
            return null;
        }

        $data = $this->consultar('detalle-personas', $desde, $hasta, $tipo);
        if (!is_array($data)) {
            return null;
        }

        $detalle = [];
        foreach ($data as $item) {
            if (!is_object($item) || $this->entero($item->TIPO_ID ?? null) !== $tipo
                || !($id = $this->entero($item->ENCUESTA_ID ?? null))) {
                return null;
            }

            // Solo datos necesarios para seguimiento. No enviar nombres, teléfonos,
            // códigos de persona, atención, agendamiento ni observaciones a la vista.
            $detalle[] = [
                'ENCUESTA_ID' => $id,
                'ESTADO' => in_array($item->ESTADO ?? null, ['GENERADA','INICIADA','FINALIZADA','RECHAZADA','ERROR','ERRORES','SIN_TELEFONO','CANCELADA'], true) ? $item->ESTADO : null,
                'FECHA_GENERACION' => $this->fecha($item->FECHA_GENERACION ?? null),
                'FECHA_INICIO' => $this->fecha($item->FECHA_INICIO ?? null),
                'FECHA_FIN' => $this->fecha($item->FECHA_FIN ?? null),
                'FECHA_RECHAZO' => $this->fecha($item->FECHA_RECHAZO ?? null),
                'PREGUNTA_ACTUAL' => $this->entero($item->PREGUNTA_ACTUAL ?? null),
            ];
        }

        return $detalle;
    }

    private function consultar(string $recurso, ?string $desde, ?string $hasta, ?int $tipo = null): mixed
    {
        $query = array_filter(['start' => $desde, 'end' => $hasta, 'tipo' => $tipo],
            static fn ($valor) => $valor !== null && $valor !== '');

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(30)
                ->withOptions([
                    'verify' => config('services.encuestas.ca_bundle') ?: true,
                    'allow_redirects' => false,
                ])
                ->get(rtrim((string) config('services.encuestas.url'), '/') . '/encuesta-data/' . $recurso, $query);

            if (!$response->successful()) {
                return null;
            }

            // Mantener la distinción JSON entre un objeto y una lista vacía.
            return json_decode($response->body(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            // No propagar al usuario ni registrar URLs/cuerpos o detalles internos.
            return null;
        }
    }

    private function normalizarResumen(object $data, bool $global = false): ?array
    {
        $resumen = [];
        foreach (['TOTAL', 'GENERADAS', 'INICIADAS', 'FINALIZADAS', 'RECHAZADAS', 'ERRORES', 'SIN_TELEFONO'] as $campo) {
            $valor = $this->entero($data->{$campo} ?? null);
            if ($valor === null && ($global || !in_array($campo, ['ERRORES', 'SIN_TELEFONO'], true))) {
                return null;
            }
            $resumen[$campo] = $valor;
        }

        $tasa = $data->TASA_FINALIZACION ?? null;
        if (!is_numeric($tasa) || (float) $tasa < 0 || (float) $tasa > 100) {
            return null;
        }
        $resumen['TASA_FINALIZACION'] = (float) $tasa;

        return $resumen;
    }

    private function entero(mixed $valor): ?int
    {
        if (!is_int($valor) && !is_string($valor)) {
            return null;
        }
        $entero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $entero === false ? null : $entero;
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }

    private function fecha(mixed $valor): ?string
    {
        if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $valor)) {
            return null;
        }

        return substr($valor, 0, 10) . ' ' . substr($valor, 11, 8);
    }
}
