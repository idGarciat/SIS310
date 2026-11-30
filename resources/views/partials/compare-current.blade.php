@if(($currentCalculationId ?? null) && (($manual ?? collect())->count() + ($auto ?? collect())->count()) > 1)
    <div id="compareCurrentModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="w-full sm:w-1/2 max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-xl">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">Comparar con otro cálculo</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">El resultado actual se comparará con la opción que elijas.</p>
                </div>
                <button type="button" onclick="closeCompareModal()" class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition-all" aria-label="Cerrar">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="GET" action="{{ route('compare') }}" class="mt-5 space-y-4">
                <input type="hidden" name="ids[]" value="{{ $currentCalculationId }}">
                <div>
                    <label for="compareWith" class="block text-xs font-semibold text-slate-600 dark:text-slate-400">Cálculo a comparar</label>
                    <select id="compareWith" name="ids[]" required class="mt-1.5 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                        @foreach([['Guardados', $manual ?? collect()], ['Historial', $auto ?? collect()]] as $group)
                            <optgroup label="{{ $group[0] }}">
                                @foreach($group[1] as $item)
                                    @if((int) $item->id !== (int) $currentCalculationId)
                                        <option value="{{ $item->id }}">{{ $item->title ? $item->title . ' · ' : '' }}{{ strtoupper($item->module) }} · {{ $item->created_at->format('d/m/Y H:i') }} (#{{ $item->id }})</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="closeCompareModal()" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800">
                        Cancelar
                    </button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                        Comparar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCompareModal() {
            const modal = document.getElementById('compareCurrentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCompareModal() {
            const modal = document.getElementById('compareCurrentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endif
