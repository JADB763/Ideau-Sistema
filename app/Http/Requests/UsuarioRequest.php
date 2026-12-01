<?php

namespace App\Http\Requests;

use App\Enums\TipoUsuario;
use App\Models\Usuario;
use App\Rules\Cpf;
use App\Support\Cpf as CpfSupport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cadastro e edição de contas pela coordenação. O tipo é escolhido na criação e não muda depois.
 */
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->route('usuario');

        return $usuario
            ? $this->user()->can('update', $usuario)
            : $this->user()->can('create', Usuario::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => CpfSupport::normalizar($this->input('cpf')),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Usuario|null $usuario */
        $usuario = $this->route('usuario');
        $tipo = $usuario?->tipo_usuario ?? TipoUsuario::tryFrom((string) $this->input('tipo_usuario'));
        $ehAluno = $tipo === TipoUsuario::Aluno;

        return [
            'tipo_usuario' => $usuario ? ['prohibited'] : ['required', Rule::enum(TipoUsuario::class)],
            'nome_completo' => ['required', 'string', 'max:180'],
            'cpf' => ['required', new Cpf, Rule::unique('Usuario', 'cpf')->ignore($usuario)],
            'data_nascimento' => ['required', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:254', Rule::unique('Usuario', 'email')->ignore($usuario)],
            // Os modelos de documento usam matrícula, curso e instituição do aluno.
            'matricula' => $ehAluno
                ? ['required', 'string', 'max:30', Rule::unique('Usuario', 'matricula')->where('tipo_usuario', TipoUsuario::Aluno->value)->ignore($usuario)]
                : ['prohibited'],
            'curso' => $ehAluno ? ['required', 'string', 'max:180'] : ['prohibited'],
            'instituicao' => $ehAluno ? ['required', 'string', 'max:180'] : ['prohibited'],
            'area' => $tipo === TipoUsuario::Professor ? ['nullable', 'string', 'max:180'] : ['prohibited'],
            // Na edição, a senha só muda se for preenchida (a coordenação redefine senhas esquecidas).
            'senha' => [$usuario ? 'nullable' : 'required', 'string', 'min:10', 'max:72', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tipo_usuario' => 'tipo de usuário',
            'matricula' => 'matrícula',
            'instituicao' => 'instituição',
            'area' => 'área de atuação',
        ];
    }

    /**
     * Dados para gravar: sem senha vazia e, na edição, sem o tipo ("prohibited" ainda deixa passar valor vazio).
     *
     * @return array<string, mixed>
     */
    public function dados(): array
    {
        $ignorar = $this->route('usuario') ? ['senha_confirmation', 'tipo_usuario'] : ['senha_confirmation'];

        return array_filter($this->safe()->except($ignorar), fn ($valor, $campo) => $campo !== 'senha' || filled($valor), ARRAY_FILTER_USE_BOTH);
    }
}
