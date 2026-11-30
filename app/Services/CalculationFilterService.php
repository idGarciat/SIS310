<?php

namespace App\Services;

use App\Models\Calculation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CalculationFilterService
{
    private const MODULES = ['pronosticos', 'indicadores', 'pareto', 'pap'];

    /**
     * Normaliza los filtros de las vistas de cálculos.
     */
    public function values(Request $request): array
    {
        $module = $request->query('module');

        return [
            'q' => trim((string) $request->query('q', '')),
            'module' => is_string($module) && in_array($module, self::MODULES, true) ? $module : '',
            'from' => $this->validDate($request->query('from')),
            'to' => $this->validDate($request->query('to')),
            'sort' => $request->query('sort') === 'oldest' ? 'oldest' : 'recent',
        ];
    }

    private function validDate(mixed $value): string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }

    /**
     * Aplica módulo, texto, rango de fechas y orden a la consulta.
     * $source = 'manual' | 'auto' | null (todos, para el historial del admin).
     */
    public function apply(Builder $query, array $filters, ?string $source): Builder
    {
        if (($filters['module'] ?? '') !== '') {
            $query->where('module', $filters['module']);
        }

        $search = (string) ($filters['q'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search, $source): void {
                // Los guardados tienen título y notas; el historial se busca por módulo e id.
                if ($source !== 'auto') {
                    $builder->where('title', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%");
                } else {
                    $builder->where('module', 'like', "%{$search}%");
                    if (ctype_digit($search)) {
                        $builder->orWhere('id', (int) $search);
                    }
                }
            });
        }

        if (($filters['from'] ?? '') !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (($filters['to'] ?? '') !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->orderBy('created_at', ($filters['sort'] ?? 'recent') === 'oldest' ? 'asc' : 'desc');
    }

    /**
     * Devuelve el paginador y los filtros normalizados.
     */
    public function paginate(Request $request, ?string $source, int $userId, int $perPage = 10): array
    {
        $values = $this->values($request);

        $query = Calculation::query()->where('user_id', $userId);
        if ($source !== null) {
            $query->where('source', $source);
        }

        return [
            $this->apply($query, $values, $source)->paginate($perPage)->withQueryString(),
            $values,
        ];
    }
}
