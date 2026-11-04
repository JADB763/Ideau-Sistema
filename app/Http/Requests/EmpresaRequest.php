<?php

namespace App\Http\Requests;

use App\Models\Empresa;
use App\Support\Cnpj;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $empresa = $this->route('empresa');

        return $empresa
            ? $this->user()->can('update', $empresa)
            : $this->user()->can('create', Empresa::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['cnpj' => Cnpj::normalizar($this->input('cnpj'))]);
    }

    /**
     * Todos os campos são usados pelos modelos de documento.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:250'],
            'cnpj' => ['required', 'digits:14', Rule::unique('Empresa', 'cnpj')->ignore($this->route('empresa'))],
            'email' => ['required', 'email', 'max:254'],
            'representante' => ['required', 'string', 'max:180'],
            'endereco' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nome' => 'razão social',
            'cnpj' => 'CNPJ',
            'endereco' => 'endereço',
        ];
    }
}
