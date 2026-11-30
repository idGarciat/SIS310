@if(!empty($result))
    @php
        $moduleNames = [
            'pronosticos' => 'Pronósticos',
            'indicadores' => 'Indicadores',
            'pareto' => 'Pareto',
            'pap' => 'PAP',
        ];
        $routeName = request()->route()->getName();
        $defaultTitle = ($moduleNames[$routeName] ?? ucfirst((string) $routeName)) . ' · ' . now()->format('d/m/Y H:i');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-indigo-500/20 bg-indigo-500/5 p-4 shadow-sm backdrop-blur-sm">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Resultado listo</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Guarda este cálculo para ponerle título y notas, y compararlo con otros resultados.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(($currentCalculationId ?? null) && (($manual ?? collect())->count() + ($auto ?? collect())->count()) > 1)
                <button type="button" onclick="openCompareModal()" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 shadow-sm transition hover:border-indigo-400 hover:text-indigo-600 dark:hover:text-indigo-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m4 5H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    Comparar este cálculo
                </button>
            @endif
            <button type="button" onclick="document.getElementById('saveCalculationModal').classList.replace('hidden', 'flex')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V7l-4-4zM15 3v6H6m6 5v5m-3-2.5h6" />
                </svg>
                Guardar cálculo
            </button>
        </div>
    </div>

    <div id="saveCalculationModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="w-full sm:w-1/2 max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-xl">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">Guardar cálculo</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Añade un título para reconocerlo después en «Guardados».</p>
                </div>
                <button type="button" onclick="document.getElementById('saveCalculationModal').classList.replace('flex', 'hidden')" class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition-all" aria-label="Cerrar">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('calculations.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="module" value="{{ $routeName }}">
                <input type="hidden" name="input_data" value="{{ json_encode($form ?? []) }}">
                <input type="hidden" name="result_data" value="{{ json_encode($result) }}">
                <div>
                    <label for="save-title" class="block text-xs font-semibold text-slate-600 dark:text-slate-400">Título</label>
                    <input type="text" id="save-title" name="title" maxlength="120" value="{{ old('title', $defaultTitle) }}"
                        class="mt-1.5 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                    @error('title')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="save-notes" class="block text-xs font-semibold text-slate-600 dark:text-slate-400">Notas <span class="font-normal text-slate-400">(opcional)</span></label>
                    <textarea id="save-notes" name="notes" rows="3" maxlength="500" placeholder="Ej.: escenario optimista, revisar con el equipo…"
                        class="mt-1.5 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="document.getElementById('saveCalculationModal').classList.replace('flex', 'hidden')" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800">
                        Cancelar
                    </button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                        Guardar cálculo
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('partials.compare-current')
@endif
