@if(isset($manual) && isset($auto) && ($manual->count() + $auto->count()) >= 2)
    <form method="GET" action="{{ route('compare') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 p-4 shadow-sm backdrop-blur-sm">
        <div class="min-w-[200px] flex-1">
            <label for="compare-first-{{ $id ?? 'list' }}" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Comparar cálculo</label>
            <select id="compare-first-{{ $id ?? 'list' }}" name="ids[]" required class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
                @foreach([['Guardados', $manual], ['Historial', $auto]] as $group)
                    <optgroup label="{{ $group[0] }}">
                        @foreach($group[1] as $item)
                            <option value="{{ $item->id }}">{{ $item->title ? $item->title . ' · ' : '' }}{{ strtoupper($item->module) }} · {{ $item->created_at->format('d/m/Y H:i') }} (#{{ $item->id }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <span class="pb-2 text-xs text-slate-400">con</span>
        <div class="min-w-[200px] flex-1">
            <label for="compare-second-{{ $id ?? 'list' }}" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Otro cálculo</label>
            <select id="compare-second-{{ $id ?? 'list' }}" name="ids[]" required class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
                @foreach([['Guardados', $manual], ['Historial', $auto]] as $group)
                    <optgroup label="{{ $group[0] }}">
                        @foreach($group[1] as $item)
                            <option value="{{ $item->id }}">{{ $item->title ? $item->title . ' · ' : '' }}{{ strtoupper($item->module) }} · {{ $item->created_at->format('d/m/Y H:i') }} (#{{ $item->id }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-500">
            Comparar
        </button>
    </form>
@endif
