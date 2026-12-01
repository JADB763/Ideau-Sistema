<?php

namespace App\Http\Controllers;

use App\Enums\TipoUsuario;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Painel de cadastros da coordenação (página "Cadastros" do Campus).
 */
class CadastroController extends Controller
{
    private const RECENTES = 8;

    public function __invoke(): View
    {
        Gate::authorize('viewAny', Usuario::class);

        $grupos = collect(TipoUsuario::cases())->map(fn (TipoUsuario $tipo) => [
            'tipo' => $tipo,
            'total' => Usuario::where('tipo_usuario', $tipo)->count(),
            'recentes' => Usuario::where('tipo_usuario', $tipo)->orderByDesc('id')->limit(self::RECENTES)->get(),
        ]);

        return view('cadastros', [
            'grupos' => $grupos,
            'totalEmpresas' => Empresa::count(),
            'empresas' => Empresa::orderByDesc('id')->limit(self::RECENTES)->get(),
        ]);
    }
}
