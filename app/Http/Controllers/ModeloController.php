<?php

namespace App\Http\Controllers;

use App\Enums\DocumentoTipo;
use App\Services\DocumentTemplates;
use Illuminate\View\View;

/**
 * Modelos de documento disponíveis, com o texto de cada um (modelos.php do Campus).
 */
class ModeloController extends Controller
{
    public function __invoke(DocumentTemplates $modelos): View
    {
        return view('modelos', [
            'modelos' => collect(DocumentoTipo::cases())->map(fn (DocumentoTipo $tipo) => [
                'tipo' => $tipo,
                'descricao' => $modelos->modelos()[$tipo->value]['descricao'],
                'fonte' => $modelos->fonte($tipo),
            ]),
        ]);
    }
}
