<?php

namespace App\Http\Requests;

use App\Enums\TipoUsuario;
use App\Models\Estagio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dados do estágio. A situação é alterada à parte, à mão, pela coordenação.
 */
class EstagioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $estagio = $this->route('estagio');

        return $estagio
            ? $this->user()->can('update', $estagio)
            : $this->user()->can('create', Estagio::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ativo = fn (TipoUsuario $tipo) => Rule::exists('Usuario', 'id')->where('tipo_usuario', $tipo->value)->where('ativo', true);

        return [
            'id_aluno' => ['required', 'integer', $ativo(TipoUsuario::Aluno)],
            'id_empresa' => ['required', 'integer', Rule::exists('Empresa', 'id')],
            'id_professor_orientador' => ['required', 'integer', $ativo(TipoUsuario::Professor)],
            'supervisor' => ['required', 'string', 'max:180'],
            'supervisor_email' => ['required', 'email', 'max:254'],
            'data_inicio' => ['required', 'date'],
            'data_termino' => ['required', 'date', 'after_or_equal:data_inicio'],
            'horas_semanais' => ['required', 'numeric', 'between:1,60'],
            'atividades' => ['required', 'string', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_aluno' => 'aluno',
            'id_empresa' => 'empresa',
            'id_professor_orientador' => 'orientador',
            'supervisor_email' => 'e-mail do supervisor',
            'data_inicio' => 'início',
            'data_termino' => 'término',
            'horas_semanais' => 'horas semanais',
            'atividades' => 'atividades previstas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data_termino.after_or_equal' => 'O término do estágio não pode ser anterior ao início.',
        ];
    }
}
