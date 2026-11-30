@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @include('partials.alerts')

    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 p-6 shadow-sm backdrop-blur-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Cálculos guardados</h1>
                <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
                    Consulta y filtra los resultados que has guardado manualmente.
                </p>
            </div>
            <a href="{{ route('historial') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                Ver historial &rarr;
            </a>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            @foreach ([
                '' => 'Todos',
                'pronosticos' => 'Pronósticos',
                'indicadores' => 'Indicadores',
                'pareto' => 'Pareto',
                'pap' => 'PAP',
            ] as $key => $label)
                <a href="{{ route('saved', $key ? ['module' => $key] : []) }}"
                    class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition-all {{ ($filters['module'] ?? '') === ($key ?: null) ? 'border-indigo-500 bg-indigo-600 text-white shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-600 dark:text-slate-300 hover:border-indigo-400' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    @include('partials.calculation-filters')

    @include('partials.compare-selector', ['id' => 'saved'])

    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 shadow-sm backdrop-blur-sm">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-950/60 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="px-6 py-4">Módulo</th>
                    <th class="px-6 py-4">Cálculo</th>
                    <th class="px-6 py-4">Fecha</th>
                    <th class="px-6 py-4">Resumen</th>
                    <th class="px-6 py-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white/50 dark:bg-transparent">
                @forelse($calculations as $calc)
                    @php
                        $labels = [
                            'pronosticos' => ['Pronósticos', 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 ring-indigo-500/20'],
                            'indicadores' => ['Indicadores', 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 ring-emerald-500/20'],
                            'pareto' => ['Pareto', 'bg-orange-500/10 text-orange-700 dark:text-orange-400 ring-orange-500/20'],
                            'pap' => ['PAP', 'bg-rose-500/10 text-rose-700 dark:text-rose-400 ring-rose-500/20'],
                        ];
                        $label = $labels[$calc->module] ?? [$calc->module, 'bg-slate-500/10 text-slate-600 ring-slate-500/20'];
                    @endphp
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition-colors">
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $label[1] }} uppercase">{{ $label[0] }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <p class="max-w-[220px] truncate text-xs font-semibold text-slate-900 dark:text-white">{{ $calc->title ?? '—' }}</p>
                            @if($calc->notes)
                                <p class="mt-0.5 max-w-[220px] truncate text-[10px] text-slate-400">{{ $calc->notes }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 dark:text-slate-400">
                            {{ $calc->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                            <div class="max-w-sm truncate text-[11px] opacity-80">
                                @if($calc->module === 'pronosticos')
                                    {{ $calc->result_data['method'] ?? 'N/A' }} · MAPE {{ $calc->result_data['summary']['mape'] ?? ($calc->result_data['series']['summary']['mape'] ?? 'N/A') }}
                                @elseif($calc->module === 'pap')
                                    Alternativa {{ $calc->result_data['alternative'] ?? 'N/A' }} · ${{ number_format($calc->result_data['totals']['Costo Total General'] ?? 0, 2) }}
                                @elseif($calc->module === 'pareto')
                                    {{ count($calc->result_data['items'] ?? []) }} productos · ${{ number_format($calc->result_data['totales']['ingresos'] ?? 0, 2) }} en ingresos
                                @else
                                    {{ count($calc->result_data['items'] ?? []) }} productos · Utilidad ${{ number_format($calc->result_data['totales']['utilidad'] ?? 0, 2) }}
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                @include('partials.edit-calculation', ['calc' => $calc])
                                <a href="{{ route($calc->module, ['recall' => $calc->id]) }}" class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 transition-all">Cargar</a>
                                <a href="{{ route('compare', ['module' => $calc->module]) }}" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition-all">Comparar</a>
                                <form action="{{ route('calculations.destroy', $calc) }}" method="POST" onsubmit="return confirm('¿Eliminar este cálculo guardado?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-400 dark:hover:bg-rose-500/20 transition-all">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                            No hay cálculos guardados con este filtro. Ejecuta un módulo y pulsa «Guardar cálculo».
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $calculations->links() }}</div>
</div>
@endsection
