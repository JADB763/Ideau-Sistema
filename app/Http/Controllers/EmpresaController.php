<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmpresaRequest;
use App\Models\Empresa;
use App\Support\Cnpj;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmpresaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Empresa::class);

        $busca = trim((string) $request->query('q'));

        $empresas = Empresa::query()
            ->withCount('estagios')
            ->when($busca !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('nome', 'like', "%{$busca}%")
                ->when(Cnpj::normalizar($busca) !== '', fn (Builder $q) => $q->orWhere('cnpj', 'like', '%'.Cnpj::normalizar($busca).'%'))))
            ->orderBy('nome')
            ->paginate(25)
            ->withQueryString();

        return view('empresas.index', compact('empresas', 'busca'));
    }

    public function create(): View
    {
        Gate::authorize('create', Empresa::class);

        return view('empresas.form', ['empresa' => new Empresa]);
    }

    public function store(EmpresaRequest $request): RedirectResponse
    {
        $empresa = Empresa::create($request->validated());
        $empresa->registrarEvento($request->user(), 'Cadastro criado');

        return redirect()->route('empresas.show', $empresa)->with('status', 'Empresa cadastrada.');
    }

    public function show(Request $request, Empresa $empresa): View
    {
        Gate::authorize('view', $empresa);

        return view('empresas.show', [
            'empresa' => $empresa,
            'estagios' => $empresa->estagios()->visivelPara($request->user())->with('aluno')->orderByDesc('data_inicio')->get(),
            'eventos' => $empresa->eventos()->with('usuario')->limit(200)->get(),
        ]);
    }

    public function edit(Empresa $empresa): View
    {
        Gate::authorize('update', $empresa);

        return view('empresas.form', compact('empresa'));
    }

    public function update(EmpresaRequest $request, Empresa $empresa): RedirectResponse
    {
        $empresa->update($request->validated());
        $empresa->registrarEvento($request->user(), 'Cadastro atualizado');

        return redirect()->route('empresas.show', $empresa)->with('status', 'Empresa atualizada.');
    }
}
