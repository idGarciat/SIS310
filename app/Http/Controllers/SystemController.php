<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use App\Models\User;
use App\Services\CalculationFilterService;
use App\Services\ProductionSystemService;
use App\Services\SuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SystemController extends Controller
{
    public function __construct(
        private readonly ProductionSystemService $service,
        private readonly SuggestionService $suggestions,
        private readonly CalculationFilterService $filters,
    ) {
    }

    private const MODULES = ['pronosticos', 'indicadores', 'pareto', 'pap'];

    private function relatedResults(string $module): array
    {
        return Calculation::where('user_id', Auth::id())
            ->where('module', $module)
            ->latest()
            ->limit(10)
            ->pluck('result_data')
            ->all();
    }

    private function getRecalledForm(Request $request): array
    {
        if ($request->has('recall')) {
            $query = Calculation::where('id', $request->query('recall'));
            
            // Si el usuario no es administrador, restringir solo a sus propios cálculos
            if (!Auth::user()?->is_admin) {
                $query->where('user_id', Auth::id());
            }

            $calc = $query->first();
            return $calc ? $calc->input_data : [];
        }
        return [];
    }

    public function loginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function registerForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function registerStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'El formato de correo no es válido.',
            'email.unique' => 'Este correo ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        return redirect()->route('dashboard');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($validated, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Las credenciales no son correctas.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function dashboard()
    {
        return view('dashboard');
    }

    public function pronosticos(Request $request)
    {
        $result = null;
        $recallId = $request->query('recall');
        $currentCalculationId = is_numeric($recallId) ? (int) $recallId : null;
        $form = $this->getRecalledForm($request);

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'metodo' => ['required', 'string'],
                'demanda' => ['required', 'string'],
                'n' => ['nullable', 'integer', 'min:2'],
                'pesos' => ['nullable', 'string'],
                'alcance' => ['nullable', 'integer', 'min:0'],
                'alpha' => ['nullable', 'numeric', 'between:0,1'],
                'beta' => ['nullable', 'numeric', 'between:0,1'],
                'proporcion' => ['nullable', 'integer', 'min:1'],
            ]);

            $demandas = $this->service->parseNumericList($validated['demanda']);
            $form = $validated;

            $result = $this->service->calculatePronosticos(
                $validated['metodo'],
                $demandas,
                $validated['n'] ?? null,
                $validated['pesos'] ?? null,
                $validated['alcance'] ?? null,
                $validated['alpha'] ?? null,
                $validated['beta'] ?? null,
                $validated['proporcion'] ?? null
            );

            if ($result) {
                $currentCalculationId = Calculation::create([
                    'user_id' => Auth::id(),
                    'source' => 'auto',
                    'module' => 'pronosticos',
                    'input_data' => $validated,
                    'result_data' => $result,
                ])->id;
            }
        }

        return view('modules.pronosticos', array_merge([
            'result' => $result,
            'form' => $form,
            'demandas' => $demandas ?? [],
            'currentCalculationId' => $currentCalculationId,
            'suggestions' => $this->suggestions->forModule('pronosticos', $result ?? [], $this->relatedResults('pronosticos')),
        ], $this->sourceCollections()));
    }

    public function indicadores(Request $request)
    {
        $result = null;
        $recallId = $request->query('recall');
        $currentCalculationId = is_numeric($recallId) ? (int) $recallId : null;
        $form = $this->getRecalledForm($request);

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'nombresProducto' => ['required', 'string'],
                'ingresos' => ['required', 'string'],
                'costosProduccion' => ['required', 'string'],
                'costosFijos' => ['required', 'string'],
                'costosAdministrativos' => ['required', 'string'],
            ]);

            $form = $validated;
            $result = $this->service->calculateIndicators(
                $this->service->parseTextList($validated['nombresProducto']),
                $this->service->parseNumericList($validated['ingresos']),
                $this->service->parseNumericList($validated['costosProduccion']),
                $this->service->parseNumericList($validated['costosFijos']),
                $this->service->parseNumericList($validated['costosAdministrativos'])
            );

            if ($result) {
                $currentCalculationId = Calculation::create([
                    'user_id' => Auth::id(),
                    'source' => 'auto',
                    'module' => 'indicadores',
                    'input_data' => $validated,
                    'result_data' => $result,
                ])->id;
            }
        }

        return view('modules.indicadores', array_merge([
            'result' => $result,
            'form' => $form,
            'currentCalculationId' => $currentCalculationId,
            'suggestions' => $this->suggestions->forModule('indicadores', $result ?? [], $this->relatedResults('indicadores')),
        ], $this->sourceCollections()));
    }

    public function pareto(Request $request)
    {
        $result = null;
        $recallId = $request->query('recall');
        $currentCalculationId = is_numeric($recallId) ? (int) $recallId : null;
        $form = $this->getRecalledForm($request);

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'nombreProductos' => ['required', 'string'],
                'unidades' => ['required', 'string'],
                'precios' => ['required', 'string'],
            ]);

            $form = $validated;
            $result = $this->service->calculatePareto(
                $this->service->parseTextList($validated['nombreProductos']),
                $this->service->parseNumericList($validated['unidades']),
                $this->service->parseNumericList($validated['precios'])
            );

            if ($result) {
                $currentCalculationId = Calculation::create([
                    'user_id' => Auth::id(),
                    'source' => 'auto',
                    'module' => 'pareto',
                    'input_data' => $validated,
                    'result_data' => $result,
                ])->id;
            }
        }

        return view('modules.pareto', array_merge([
            'result' => $result,
            'form' => $form,
            'currentCalculationId' => $currentCalculationId,
            'suggestions' => $this->suggestions->forModule('pareto', $result ?? [], $this->relatedResults('pareto')),
        ], $this->sourceCollections()));
    }

    public function pap(Request $request)
    {
        $result = null;
        $recallId = $request->query('recall');
        $currentCalculationId = is_numeric($recallId) ? (int) $recallId : null;
        $form = $this->getRecalledForm($request);

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'alternativasPAP' => ['required', 'integer', 'between:1,5'],
                'mesesTotal' => ['required', 'string'],
                'trabIniciales' => ['required', 'string'],
                'horasUnidad' => ['required', 'string'],
                'horasDia' => ['required', 'string'],
                'unidadesProducidas' => ['required', 'string'],
                'costoProduccion' => ['required', 'string'],
                'costoContratacion' => ['required', 'string'],
                'costoDespido' => ['required', 'string'],
                'costoHoraExtra' => ['required', 'string'],
                'costoSubcontratacion' => ['required', 'string'],
                'costoAlmacenamiento' => ['required', 'string'],
                'costoRotura' => ['required', 'string'],
                'costoMOhr' => ['required', 'string'],
                'demandas' => ['required', 'string'],
                'dias' => ['required', 'string'],
            ]);

            $form = $validated;
            $result = $this->service->calculatePap(
                (int) $validated['alternativasPAP'],
                $this->service->parseTextList($validated['mesesTotal']),
                $this->service->parseNumericList($validated['trabIniciales'])[0] ?? 0,
                $this->service->parseNumericList($validated['horasUnidad'])[0] ?? 0,
                $this->service->parseNumericList($validated['horasDia'])[0] ?? 0,
                $this->service->parseNumericList($validated['unidadesProducidas'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoProduccion'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoContratacion'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoDespido'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoHoraExtra'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoSubcontratacion'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoAlmacenamiento'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoRotura'])[0] ?? 0,
                $this->service->parseNumericList($validated['costoMOhr'])[0] ?? 0,
                $this->service->parseNumericList($validated['demandas']),
                $this->service->parseNumericList($validated['dias'])
            );

            if ($result) {
                $currentCalculationId = Calculation::create([
                    'user_id' => Auth::id(),
                    'source' => 'auto',
                    'module' => 'pap',
                    'input_data' => $validated,
                    'result_data' => $result,
                ])->id;
            }
        }

        return view('modules.pap', array_merge([
            'result' => $result,
            'form' => $form,
            'currentCalculationId' => $currentCalculationId,
            'suggestions' => $this->suggestions->forModule('pap', $result ?? [], $this->relatedResults('pap')),
        ], $this->sourceCollections()));
    }

    private function sourceCollections(): array
    {
        $base = Calculation::where('user_id', Auth::id())->orderBy('created_at', 'desc');

        return [
            'manual' => (clone $base)->where('source', 'manual')->limit(50)->get(['id', 'module', 'title', 'created_at', 'source']),
            'auto' => (clone $base)->where('source', 'auto')->limit(50)->get(['id', 'module', 'title', 'created_at', 'source']),
        ];
    }

    public function historial(Request $request)
    {
        [$calculations, $filters] = $this->filters->paginate($request, 'auto', Auth::id());

        return view('history', array_merge(
            compact('calculations', 'filters'),
            $this->sourceCollections()
        ));
    }

    public function storeCalculation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module' => ['required', 'in:' . implode(',', self::MODULES)],
            'title' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'input_data' => ['required', 'string'],
            'result_data' => ['required', 'string'],
        ], [
            'module.in' => 'El tipo de cálculo no es válido.',
            'title.max' => 'El título no puede superar los 120 caracteres.',
            'notes.max' => 'Las notas no pueden superar los 500 caracteres.',
            'input_data.required' => 'No hay datos de entrada para guardar.',
            'result_data.required' => 'No hay resultados para guardar.',
        ]);

        $input = json_decode($validated['input_data'], true);
        $result = json_decode($validated['result_data'], true);

        if (! is_array($input) || ! is_array($result)) {
            return back()->with('error', 'No se pudo guardar el cálculo: los datos no son válidos.');
        }

        $labels = [
            'pronosticos' => 'Pronósticos',
            'indicadores' => 'Indicadores',
            'pareto' => 'Pareto',
            'pap' => 'PAP',
        ];

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = ($labels[$validated['module']] ?? ucfirst($validated['module'])) . ' · ' . now()->format('d/m/Y H:i');
        }

        Calculation::create([
            'user_id' => Auth::id(),
            'source' => 'manual',
            'module' => $validated['module'],
            'title' => $title,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'input_data' => $input,
            'result_data' => $result,
        ]);

        return back()->with('success', 'Cálculo guardado correctamente.');
    }

    public function updateCalculation(Request $request, Calculation $calculation): RedirectResponse
    {
        if ($calculation->user_id !== Auth::id() && !Auth::user()->is_admin) {
            abort(403, 'No tienes permiso para editar este registro.');
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'title.max' => 'El título no puede superar los 120 caracteres.',
            'notes.max' => 'Las notas no pueden superar los 500 caracteres.',
        ]);

        $calculation->title = trim((string) ($validated['title'] ?? '')) ?: null;
        $calculation->notes = trim((string) ($validated['notes'] ?? '')) ?: null;
        $calculation->save();

        return back()->with('success', 'Título y notas actualizados correctamente.');
    }

    public function saveFromHistory(Calculation $calculation): RedirectResponse
    {
        // Si no es el dueño del registro ni es administrador, abortar con 403
        if ($calculation->user_id !== Auth::id() && !Auth::user()->is_admin) {
            abort(403, 'No tienes permiso para guardar este registro.');
        }

        $calculation->source = 'manual';
        $calculation->save();

        return back()->with('success', 'Cálculo movido a «Guardados» correctamente.');
    }

    public function saved(Request $request)
    {
        [$calculations, $filters] = $this->filters->paginate($request, 'manual', Auth::id());

        return view('saved', array_merge(
            compact('calculations', 'filters'),
            $this->sourceCollections()
        ));
    }

    public function compare(Request $request)
    {
        $ids = collect($request->query('ids', []))
            ->filter(static fn ($value) => is_numeric($value))
            ->map(static fn ($value) => (int) $value)
            ->all();

        $module = $request->query('module');
        $module = is_string($module) && in_array($module, self::MODULES, true) ? $module : null;

        $source = $request->query('source');
        $source = is_string($source) && in_array($source, ['manual', 'auto'], true) ? $source : 'manual';

        $query = Calculation::where('user_id', Auth::id())->orderBy('created_at', 'desc');

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        } elseif ($module) {
            $query->where('module', $module);
        } else {
            $query->where('source', $source);
        }

        $calculations = $query->limit(6)->get();
        $first = $calculations->first();

        $suggestions = $first
            ? $this->suggestions->forModule(
                $first->module,
                $first->result_data,
                $calculations->skip(1)->pluck('result_data')->all()
            )
            : [];

        return view('compare', array_merge(
            compact('calculations', 'suggestions', 'source'),
            $this->sourceCollections()
        ));
    }

    public function destroyCalculation(Calculation $calculation): RedirectResponse
    {
        // Si no es el dueño del registro ni es administrador, abortar con 403
        if ($calculation->user_id !== Auth::id() && !Auth::user()->is_admin) {
            abort(403, 'No tienes permiso para eliminar este registro.');
        }

        $calculation->delete();

        return back()->with('success', 'Registro eliminado correctamente.');
    }
}
