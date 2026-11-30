@extends('layouts.app')

@section('content')
@php
    $labels = [
        'pronosticos' => ['Pronósticos', 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 ring-indigo-500/20'],
        'indicadores' => ['Indicadores', 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 ring-emerald-500/20'],
        'pareto' => ['Pareto', 'bg-orange-500/10 text-orange-700 dark:text-orange-400 ring-orange-500/20'],
        'pap' => ['PAP', 'bg-rose-500/10 text-rose-700 dark:text-rose-400 ring-rose-500/20'],
    ];

    $bestPap = null;
    $bestMape = null;

    foreach ($calculations as $item) {
        if ($item->module === 'pap') {
            $value = $item->result_data['totals']['Costo Total General'] ?? null;
            if ($value !== null && ($bestPap === null || (float) $value < $bestPap)) {
                $bestPap = (float) $value;
            }
        }

        if ($item->module === 'pronosticos') {
            $value = $item->result_data['summary']['mape'] ?? $item->result_data['series']['summary']['mape'] ?? null;
            if ($value !== null && ($bestMape === null || (float) $value < $bestMape)) {
                $bestMape = (float) $value;
            }
        }
    }
@endphp

<div class="space-y-6">
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 p-6 shadow-sm backdrop-blur-sm">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Comparación de cálculos</h1>
        <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
            Resultados lado a lado. Se resalta el mejor valor cuando es posible compararlos.
        </p>
        <div class="mt-4 flex flex-wrap gap-3 text-xs">
            <a href="{{ route('saved') }}" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Volver a guardados</a>
            <a href="{{ route('historial') }}" class="font-semibold text-slate-500 hover:underline">Historial</a>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach(['manual' => 'Guardados', 'auto' => 'Historial'] as $key => $label)
            <a href="{{ route('compare', ['source' => $key]) }}"
                class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition-all {{ $source === $key ? 'border-indigo-500 bg-indigo-600 text-white shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-600 dark:text-slate-300 hover:border-indigo-400' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if($calculations->count() < 2)
        <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-4 text-sm text-amber-700 dark:text-amber-400">
            Se encontró {{ $calculations->count() }} cálculo. Guarda al menos dos para poder compararlos.
        </div>
    @endif

    @include('partials.suggestions', ['suggestions' => $suggestions])

    <div class="grid gap-6 md:grid-cols-2">
        @foreach($calculations as $calc)
            @php $label = $labels[$calc->module] ?? [$calc->module, 'bg-slate-500/10 text-slate-600 ring-slate-500/20']; @endphp
            <article class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 p-5 shadow-sm backdrop-blur-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $label[1] }} uppercase">{{ $label[0] }}</span>
                        @if(($calc->source ?? 'auto') === 'manual')
                            <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Guardado</span>
                        @else
                            <span class="inline-flex items-center rounded-md bg-slate-500/10 px-2 py-1 text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 ring-1 ring-inset ring-slate-500/20">Historial</span>
                        @endif
                    </div>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $calc->created_at->format('d/m/Y H:i') }} · #{{ $calc->id }}</span>
                </div>

                @if($calc->title)
                    <h3 class="mt-3 text-base font-semibold text-slate-900 dark:text-white">{{ $calc->title }}</h3>
                @endif
                @if($calc->notes)
                    <p class="mt-1 text-xs italic text-slate-500 dark:text-slate-400">{{ $calc->notes }}</p>
                @endif

                @if($calc->module === 'pap')
                    <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-white">
                        Alternativa {{ $calc->result_data['alternative'] ?? 'N/A' }}
                    </p>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <tbody>
                                @foreach(($calc->result_data['totals'] ?? []) as $name => $value)
                                    @php $isBest = $name === 'Costo Total General' && $bestPap !== null && abs((float) $value - $bestPap) < 0.01; @endphp
                                    <tr class="{{ $isBest ? 'bg-emerald-500/10' : '' }}">
                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $name }}</td>
                                        <td class="py-2 text-right font-semibold {{ $isBest ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-900 dark:text-white' }}">
                                            {{ is_numeric($value) ? number_format((float) $value, 2) : $value }}
                                            @if($isBest) &star; @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif($calc->module === 'pronosticos')
                    <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-white">
                        {{ $calc->result_data['method'] ?? 'Método desconocido' }}
                    </p>
                    <div class="mt-3 grid grid-cols-3 gap-3">
                        @foreach(['mad' => 'MAD', 'mse' => 'MSE', 'mape' => 'MAPE'] as $key => $name)
                            @php
                                $value = $calc->result_data['summary'][$key] ?? $calc->result_data['series']['summary'][$key] ?? null;
                                $isBest = $key === 'mape' && $bestMape !== null && $value !== null && abs((float) $value - $bestMape) < 0.001;
                            @endphp
                            <div class="rounded-lg border {{ $isBest ? 'border-emerald-500/30 bg-emerald-500/10' : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/60' }} p-3">
                                <p class="text-[10px] font-semibold uppercase text-slate-400">{{ $name }}</p>
                                <p class="mt-1 text-lg font-bold {{ $isBest ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-900 dark:text-white' }}">
                                    {{ $value === null ? 'N/A' : number_format((float) $value, 2) }}
                                    @if($isBest) &star; @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                @elseif($calc->module === 'pareto')
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="text-[10px] uppercase text-slate-400">
                                <tr><th class="py-2 pr-3 text-left">Producto</th><th class="py-2 pr-3 text-right">Ingreso</th><th class="py-2 text-right">Acumulado</th></tr>
                            </thead>
                            <tbody>
                                @foreach(($calc->result_data['items'] ?? []) as $item)
                                    <tr>
                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $item['nombre'] }}</td>
                                        <td class="py-2 pr-3 text-right text-slate-900 dark:text-white">${{ number_format($item['ingreso'] ?? 0, 2) }}</td>
                                        <td class="py-2 text-right font-semibold text-indigo-600 dark:text-indigo-400">{{ $item['porcentajeAcumulado'] ?? 0 }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="text-[10px] uppercase text-slate-400">
                                <tr><th class="py-2 pr-3 text-left">Producto</th><th class="py-2 pr-3 text-right">Utilidad</th><th class="py-2 text-right">Rentabilidad</th></tr>
                            </thead>
                            <tbody>
                                @foreach(($calc->result_data['items'] ?? []) as $item)
                                    <tr>
                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $item['nombre'] }}</td>
                                        <td class="py-2 pr-3 text-right {{ ($item['utilidad'] ?? 0) < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-white' }}">${{ number_format($item['utilidad'] ?? 0, 2) }}</td>
                                        <td class="py-2 text-right font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($item['rentabilidadVentas'] ?? 0, 2) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="mt-4 border-t border-slate-100 dark:border-slate-800 pt-3">
                    <a href="{{ route($calc->module, ['recall' => $calc->id]) }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Cargar estos datos &rarr;</a>
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
