<button type="button" onclick="document.getElementById('editCalc{{ $calc->id }}').classList.replace('hidden', 'flex')" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition-all">
    Editar
</button>

<div id="editCalc{{ $calc->id }}" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full sm:w-1/2 max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-xl">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">Editar cálculo</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Personaliza el título y añade notas para identificarlo mejor.</p>
            </div>
            <button type="button" onclick="document.getElementById('editCalc{{ $calc->id }}').classList.replace('flex', 'hidden')" class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition-all" aria-label="Cerrar">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('calculations.update', $calc) }}" class="mt-5 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label for="edit-title-{{ $calc->id }}" class="block text-xs font-semibold text-slate-600 dark:text-slate-400">Título</label>
                <input type="text" id="edit-title-{{ $calc->id }}" name="title" maxlength="120" value="{{ old('title', $calc->title) }}"
                    class="mt-1.5 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                @error('title')
                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="edit-notes-{{ $calc->id }}" class="block text-xs font-semibold text-slate-600 dark:text-slate-400">Notas</label>
                <textarea id="edit-notes-{{ $calc->id }}" name="notes" rows="3" maxlength="500"
                    class="mt-1.5 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">{{ old('notes', $calc->notes) }}</textarea>
                @error('notes')
                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="document.getElementById('editCalc{{ $calc->id }}').classList.replace('flex', 'hidden')" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</div>
