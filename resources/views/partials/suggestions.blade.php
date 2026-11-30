@if(!empty($suggestions))
    @php
        $styles = [
            'success' => 'border-emerald-500/20 bg-emerald-500/5 text-emerald-700 dark:text-emerald-300',
            'warning' => 'border-amber-500/20 bg-amber-500/5 text-amber-700 dark:text-amber-300',
            'info' => 'border-sky-500/20 bg-sky-500/5 text-sky-700 dark:text-sky-300',
        ];
    @endphp
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 p-5 shadow-sm backdrop-blur-sm">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5m-4 5h8m-7 3h6a2 2 0 002-2v-2.5a6 6 0 10-12 0V19a2 2 0 002 2z" />
            </svg>
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sugerencias automáticas</h3>
        </div>
        <ul class="mt-3 space-y-2">
            @foreach($suggestions as $suggestion)
                <li class="rounded-lg border px-3 py-2.5 {{ $styles[$suggestion['tipo'] ?? 'info'] ?? $styles['info'] }}">
                    <p class="text-xs font-bold">{{ $suggestion['titulo'] }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed opacity-90">{{ $suggestion['detalle'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
@endif
