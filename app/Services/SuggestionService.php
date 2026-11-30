<?php

namespace App\Services;

class SuggestionService
{
    /**
     * Genera recomendaciones automáticas a partir del resultado actual y de
     * cálculos guardados previamente del mismo módulo.
     */
    public function forModule(string $module, array $result, array $related = []): array
    {
        if ($result === []) {
            return [];
        }

        return match ($module) {
            'pap' => $this->forPap($result, $related),
            'pareto' => $this->forPareto($result),
            'indicadores' => $this->forIndicadores($result),
            'pronosticos' => $this->forPronosticos($result, $related),
            default => [],
        };
    }

    private function forPap(array $result, array $related): array
    {
        $candidates = array_merge([$result], $related);
        $costs = [];

        foreach ($candidates as $candidate) {
            $cost = $candidate['totals']['Costo Total General'] ?? null;

            if ($cost !== null) {
                $costs[] = [
                    'alternative' => $candidate['alternative'] ?? null,
                    'cost' => (float) $cost,
                ];
            }
        }

        if (count($costs) > 1) {
            usort($costs, static fn ($left, $right) => $left['cost'] <=> $right['cost']);

            $best = $costs[0];
            $worst = $costs[count($costs) - 1];
            $saving = $worst['cost'] - $best['cost'];
            $label = $best['alternative'] ? "la alternativa {$best['alternative']}" : 'la estrategia evaluada';

            return [[
                'titulo' => 'Estrategia recomendada',
                'detalle' => "De " . count($costs) . " simulaciones comparadas, {$label} es la más económica con un costo total de $" . number_format($best['cost'], 2) . ". La diferencia frente a la más costosa es de $" . number_format($saving, 2) . ".",
                'tipo' => 'success',
            ]];
        }

        $breakdown = array_filter(
            $result['totals'] ?? [],
            static fn ($value, $key) => str_starts_with((string) $key, 'Costo') && $key !== 'Costo Total General',
            ARRAY_FILTER_USE_BOTH
        );
        arsort($breakdown);

        $topKey = array_key_first($breakdown);
        $topValue = $breakdown[$topKey] ?? 0;

        if (! $topKey) {
            return [];
        }

        return [[
            'titulo' => 'Rubro con mayor impacto',
            'detalle' => "El mayor componente del costo es «{$topKey}» con $" . number_format((float) $topValue, 2) . ". Reduce este rubro o guarda más alternativas para compararlas y encontrar la estrategia más barata.",
            'tipo' => 'warning',
        ]];
    }

    private function forPareto(array $result): array
    {
        $items = $result['items'] ?? [];
        $vitales = array_values(array_filter(
            $items,
            static fn ($item) => (float) ($item['porcentajeAcumulado'] ?? 0) <= 80
        ));

        if ($vitales === []) {
            return [[
                'titulo' => 'Sin concentración clara',
                'detalle' => 'Ningún grupo de productos concentra el 80% de los ingresos. Revisa los precios y volúmenes antes de priorizar.',
                'tipo' => 'info',
            ]];
        }

        $nombres = implode(', ', array_column($vitales, 'nombre'));
        $porcentaje = end($vitales)['porcentajeAcumulado'] ?? 0;

        return [[
            'titulo' => 'Pocos vitales detectados',
            'detalle' => "Los productos {$nombres} concentran el {$porcentaje}% de los ingresos. Prioriza su producción, inventario y esfuerzo comercial.",
            'tipo' => 'success',
        ]];
    }

    private function forIndicadores(array $result): array
    {
        $items = $result['items'] ?? [];
        $riesgo = array_values(array_filter(
            $items,
            static fn ($item) => (float) ($item['utilidad'] ?? 0) < 0 || (float) ($item['rentabilidadVentas'] ?? 0) < 10
        ));

        $suggestions = [];

        if ($riesgo !== []) {
            $nombres = implode(', ', array_column($riesgo, 'nombre'));
            $suggestions[] = [
                'titulo' => 'Productos a revisar',
                'detalle' => "{$nombres} tienen utilidad negativa o rentabilidad inferior al 10%. Evalúa subir precios o reducir costos antes de seguir produciendo.",
                'tipo' => 'warning',
            ];
        }

        usort($items, static fn ($left, $right) => ($right['rentabilidadVentas'] ?? 0) <=> ($left['rentabilidadVentas'] ?? 0));

        $mejor = $items[0] ?? null;

        if ($mejor) {
            $suggestions[] = [
                'titulo' => 'Mejor margen',
                'detalle' => "«{$mejor['nombre']}» es el producto más rentable con un {$mejor['rentabilidadVentas']}% sobre ventas. Es un buen candidato para impulsar.",
                'tipo' => 'success',
            ];
        }

        return $suggestions;
    }

    private function forPronosticos(array $result, array $related): array
    {
        $candidates = array_merge([$result], $related);
        $metrics = [];

        foreach ($candidates as $candidate) {
            $mape = $candidate['summary']['mape']
                ?? $candidate['series']['summary']['mape']
                ?? null;

            if ($mape !== null) {
                $metrics[] = [
                    'method' => $candidate['method'] ?? 'Método desconocido',
                    'mape' => (float) $mape,
                ];
            }
        }

        if (count($metrics) > 1) {
            usort($metrics, static fn ($left, $right) => $left['mape'] <=> $right['mape']);
            $best = $metrics[0];

            return [[
                'titulo' => 'Método más preciso',
                'detalle' => "«{$best['method']}» presenta el menor MAPE ({$best['mape']}%) entre " . count($metrics) . " pronósticos comparados. Úsalo como referencia para la demanda futura.",
                'tipo' => 'success',
            ]];
        }

        $mape = $metrics[0]['mape'] ?? null;

        if ($mape === null) {
            return [[
                'titulo' => 'Sin métrica de error',
                'detalle' => 'Este método no genera MAPE. Guarda otros pronósticos para poder comparar precisión entre modelos.',
                'tipo' => 'info',
            ]];
        }

        if ($mape > 20) {
            return [[
                'titulo' => 'Error elevado',
                'detalle' => "El MAPE es de {$mape}%, por encima del 20%. Prueba otro método o revisa la serie histórica antes de planificar.",
                'tipo' => 'warning',
            ]];
        }

        return [[
            'titulo' => 'Precisión aceptable',
            'detalle' => "El MAPE es de {$mape}%. Guarda este pronóstico y ejecuta otros métodos para comparar cuál se ajusta mejor.",
            'tipo' => 'success',
        ]];
    }
}
