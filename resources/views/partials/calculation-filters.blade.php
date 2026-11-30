@php
    $filters = $filters ?? ['q' => '', 'module' => '', 'from' => '', 'to' => '', 'sort' => 'recent'];
@endphp
<form method="GET" action="{{ request()->url() }}" class="grid gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 p-4 shadow-sm backdrop-blur-sm sm:grid-cols-2 lg:grid-cols-5">
    <div class="lg:col-span-2">
        <label for="filter-q" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Buscar</label>
        <input type="text" id="filter-q" name="q" value="{{ $filters['q'] }}" placeholder="Título, notas, módulo o #id"
            class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
    </div>
    <div>
        <label for="filter-module" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Módulo</label>
        <select id="filter-module" name="module" class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
            <option value="">Todos</option>
            @foreach(['pronosticos' => 'Pronósticos', 'indicadores' => 'Indicadores', 'pareto' => 'Pareto', 'pap' => 'PAP'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['module'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="filter-from" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Desde</label>
        <input type="date" id="filter-from" name="from" value="{{ $filters['from'] }}"
            class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
    </div>
    <div>
        <label for="filter-to" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Hasta</label>
        <input type="date" id="filter-to" name="to" value="{{ $filters['to'] }}"
            class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
    </div>
    <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-5">
        <div class="min-w-[150px] flex-1">
            <label for="filter-sort" class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Orden</label>
            <select id="filter-sort" name="sort" class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500">
                <option value="recent" @selected($filters['sort'] === 'recent')>Más recientes</option>
                <option value="oldest" @selected($filters['sort'] === 'oldest')>Más antiguos</option>
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-500">Filtrar</button>
        <a href="{{ request()->url() }}" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 transition hover:border-indigo-400">Limpiar</a>
    </div>
</form>
